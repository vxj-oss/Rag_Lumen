<?php

namespace App\Jobs;

use App\Models\RagChunk;
use App\Models\RagDocument;
use App\RAG\Chunkers\TextChunkerInterface;
use App\RAG\Embeddings\EmbeddingServiceInterface;
use App\RAG\Loaders\DocxDocumentLoader;
use App\RAG\Loaders\PdfDocumentLoader;
use App\RAG\Loaders\TxtDocumentLoader;
use App\RAG\Services\TextNormalizer;
use App\RAG\VectorStores\VectorStoreInterface;
use App\Support\Enums\RagDocumentStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

use function Illuminate\Support\defer;

class ProcessRagDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    public function __construct(private int $ragDocumentId) {}

    /**
     * Procesa el documento justo después de responder al usuario, dentro de la misma petición.
     * No necesita worker de colas corriendo: en Railway permite que el servidor duerma cuando no se usa.
     * (dispatchSync conserva el manejo de errores: si falla, se llama a failed() y el documento queda "Falló".)
     */
    public static function despuesDeResponder(int $ragDocumentId): void
    {
        defer(function () use ($ragDocumentId) {
            set_time_limit(300);

            try {
                static::dispatchSync($ragDocumentId);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    public function backoff(): array
    {
        return [30, 60, 120];
    }

    public function handle(
        TextNormalizer $normalizer,
        TextChunkerInterface $chunker,
        EmbeddingServiceInterface $embeddingService,
        VectorStoreInterface $vectorStore,
    ): void {
        $document = RagDocument::find($this->ragDocumentId);

        if ($document === null) {
            return;
        }

        $document->update(['estado' => RagDocumentStatus::Processing->value]);

        $loader = $this->resolveLoader($document->tipo_mime);

        if ($loader === null) {
            $this->markFailed($document, "No hay un extractor disponible para el tipo {$document->tipo_mime}.");

            return;
        }

        $filePath = Storage::disk(config('rag.storage_disk'))->path($document->ruta_archivo);
        $rawText = $loader->extractText($filePath);
        $normalizedText = $normalizer->normalize($rawText);

        if ($normalizedText === '') {
            $this->markFailed($document, 'No se pudo extraer texto del documento (puede estar vacío o ser una imagen escaneada).');

            return;
        }

        $textChunks = $chunker->chunk($normalizedText);

        if ($textChunks === []) {
            $this->markFailed($document, 'No se pudo generar ningún fragmento a partir del texto extraído.');

            return;
        }

        $vectors = config('rag.lexical_only') ? [] : $embeddingService->embedMany($textChunks);

        DB::transaction(function () use ($document, $textChunks, $vectors, $vectorStore) {
            $document->chunks()->delete();

            foreach ($textChunks as $index => $content) {
                $chunk = RagChunk::create([
                    'documento_id' => $document->id,
                    'contenido' => $content,
                    'indice_fragmento' => $index,
                    'metadatos' => null,
                    'referencia_vector' => null,
                ]);

                if (isset($vectors[$index])) {
                    $vectorStore->store($chunk, $vectors[$index]);
                }
            }

            $document->update([
                'estado' => RagDocumentStatus::Processed->value,
                'motivo_fallo' => null,
            ]);
        });
    }

    public function failed(?Throwable $exception): void
    {
        $document = RagDocument::find($this->ragDocumentId);

        if ($document !== null) {
            $this->markFailed($document, $exception?->getMessage() ?? 'Error desconocido al procesar el documento.');
        }
    }

    private function resolveLoader(string $mimeType)
    {
        foreach ([new PdfDocumentLoader, new DocxDocumentLoader, new TxtDocumentLoader] as $loader) {
            if ($loader->supports($mimeType)) {
                return $loader;
            }
        }

        return null;
    }

    private function markFailed(RagDocument $document, string $reason): void
    {
        $document->update([
            'estado' => RagDocumentStatus::Failed->value,
            'motivo_fallo' => $reason,
        ]);
    }
}
