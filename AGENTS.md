# AGENTS.md — Rag_Lumen (Agente RAG Marketing)

Laravel 13 · PHP ^8.3 · MySQL 8 (local DB `marketing_rag_agent`) · Blade + Tailwind 3 + Alpine.js + Vite · Auth via `laravel/breeze` (Blade) + `spatie/laravel-permission`. UI locale `es`.

## Commands (use these, not generic equivalents)

- First setup: `composer setup` (install + `.env` copy + key + migrate + `npm install` + build).
- Dev (runs 4 processes): `composer dev` = `artisan serve` + `artisan queue:listen --tries=1` + `artisan pail` + `npm run dev`. RAG uploads stall without the queue worker.
- Tests: `composer test` (`artisan config:clear` + `artisan test`). Single file: `php artisan test tests/Feature/ProfileTest.php`. Suite uses sqlite `:memory:` (see `phpunit.xml`) — no MySQL needed for tests.
- Format: `vendor/bin/pint` (Laravel Pint). No lint/typecheck script configured.
- Frontend: `npm run dev` / `npm run build`. Vite entries include `resources/css/app.css`, `resources/js/app.js`, `resources/views/dashboard/js/dashboard.js` — add new per-module JS to `vite.config.js` input.
- Admin seed (migrations create no users): `php artisan app:create-admin [--name= --email= --password=]`.
- Alerts cron: `alerts:generate` runs hourly via `routes/console.php`. Scheduled command + `GenerateAlertsCommand`.

## Architecture (non-obvious)

- 5-layer rule from `docs/fase-1-arquitectura.md`: MySQL/Eloquent (facts) → `app/Services/` (`ProjectMetricsService`, `ProjectRiskService`, `ProjectDecisionService` — pure, deterministic) → `app/RAG/` (retrieval) → LLM (only redacts, never computes risk) → Blade. Keep business logic out of Tools/agents; Tools only adapt Services/Models.
- `app/RAG/` is interface-bound in `app/Providers/AppServiceProvider.php`: `TextChunkerInterface→FixedSizeTextChunker`, `EmbeddingServiceInterface→Ollama|Cohere`, `AnswerGeneratorInterface→Ollama|Groq`, `VectorStoreInterface→MySqlJsonVectorStore`, `RetrieverInterface→SemanticRetriever`. Add providers behind these interfaces; switch via env, never hardcode.
- RAG pipeline (`app/Jobs/ProcessRagDocument.php`, `tries=3`, backoff 30/60/120s): upload → `rag_documents.status=pending` → queue → loader by mime → normalize → chunk → embed → `rag_chunks` + vector store → `processed`/`failed` with `failure_reason`. Supported: pdf, docx, txt, md, csv (`config/rag.php`: max 10 MB, chunk 800/overlap 100, top_k 5, context 6000 chars, disk `local`, path `rag-documents`). Only `Pdf/Docx/TxtDocumentLoader` exist — md/csv accepted by validation but check loader coverage before relying on them.
- Vector store is `MySqlJsonVectorStore` (embeddings as JSON in `rag_chunks.vector_reference`, cosine in PHP). Fine for hundreds/low-thousands of chunks; replace only the `VectorStoreInterface` binding to scale.
- Permission filtering happens in the Retriever/backend (`app/Support/RagAccessScope.php`, `app/Policies/RagDocumentPolicy.php`), never in the LLM prompt. Preserve this on any RAG change. Web authz: `ProjectPolicy`, `TaskPolicy`, `EmployeePolicy` + spatie roles.
- Task progress: `RecordTaskProgressAction` writes immutable `task_progress_updates` + updates `tasks`; alerts flow from Services, not from the controller.

## Env / provider gotchas

- Local RAG needs Ollama daemon at `OLLAMA_BASE_URL` (default `http://127.0.0.1:11434`) with models `all-minilm` (embed) + `llama3:8b` (chat). Production uses `RAG_EMBEDDING_PROVIDER=cohere` / `RAG_COMPLETION_PROVIDER=groq` + `COHERE_API_KEY` / `GROQ_API_KEY` (Groq model catalog changes often — verify at console.groq.com/docs/models).
- **Embedding dimension switch is breaking**: Ollama 384 vs Cohere 1024 (`config/rag.php`). Changing providers silently orphans old chunks (no error, just no hits) — reprocess via "Reintentar" / reset status to `pending`.
- Queue/session/cache all default to `database` (`QUEUE_CONNECTION=database`). Hostinger deploy (`docs/despliegue-hostinger.md`): no persistent processes — use per-minute cron `schedule:run` + `queue:work --stop-when-empty --max-time=50`; document root must be `public/`; `APP_DEBUG=false` + `SESSION_SECURE_COOKIE=true`; `migrate --force`.

## Conventions

- 4-space, LF, `EditorConfig`; Spanish UI/messages. No Repository/DTO/CQRS pattern (Eloquent + Form Requests + Services/Actions only).
- Design docs in `docs/fase-*.md` are proposals — trust `config/`, `composer.json` scripts, and `app/` bindings over prose when they conflict.
