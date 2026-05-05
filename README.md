# Try On Backend (Virtual Try‑On API)

This repository is a production-oriented backend for a **virtual try‑on** workflow: it takes **person photos** and **product/garment images**, validates them, and generates a **photorealistic try‑on result** (the same person wearing the target garment).

The project is designed as a case study showing how to integrate modern generative AI into a web product with a practical, scalable pipeline (API → queue → AI providers → storage → status polling).

## The problem

E-commerce teams often want “try it on” experiences, but face a few hard constraints:

- **Input quality is inconsistent**: user photos can be low-res, contain prohibited content, or be missing key details.
- **Generation must be production-safe**: a try-on pipeline must include safety checks and clear failure modes.
- **The workflow must scale**: image generation is slow/expensive and should run asynchronously, with observable status.

## The solution (what this backend provides)

- **A clean API** to create and track try-on orders.
- **A two-stage image pipeline**:
  - **Stage 1 — validation & safety checks** (content moderation for all reference images).
  - **Stage 2 — try-on generation** (photorealistic image generation with identity + garment fidelity requirements).
- **Async processing via queues** so the API stays responsive.
- **Media storage with optimized conversions** to reduce payload size and cost.

## How the pipeline works (high level)

1. **Order creation (API)**
   - Client uploads person reference images + product reference images.
   - Backend stores inputs and enqueues generation.

2. **Input normalization**
   - Images are converted to an optimized format/size (configurable) for AI requests.
   - Thumbnails are generated for web previews.

3. **Safety / moderation (detection & validation stage)**
   - All reference images are checked together.
   - If unsafe, the order is marked as `error` with a user-safe message.

4. **Try‑on generation (image model stage)**
   - The generator receives:
     - person images (identity anchor)
     - product images (garment source of truth)
     - optional product name
   - The prompt enforces identity preservation + garment fidelity.
   - The system retries transient provider failures (up to 3 attempts with backoff).

5. **Storage & status**
   - Generated result is saved to media storage.
   - Order status is updated (`new` → `in_progress` → `completed` / `error`).

## Models & providers

This project uses **OpenRouter** as a provider gateway via the `Prism` abstraction:

- **Moderation (text)**: `qwen/qwen3.5-9b` (configurable via `ORDER_MODERATION_MODEL`)
- **Image generation**: `google/gemini-3.1-flash-image-preview` (via custom `openrouter-image` provider)

Generation options are tuned for production use (aspect ratio `1:1`, size `1K`, timeout, retries).

## API (v1)

Main endpoints are defined in `routes/api/v1.php`:

- `POST /api/v1/orders` — create a try-on order (uploads images; enqueues async generation)
- `GET /api/v1/orders` — list orders (pagination + filters/sorts)
- `GET /api/v1/orders/{order}` — fetch a single order with current status/results
- `DELETE /api/v1/orders/{order}` — delete an order

## Tech stack

- **Backend**: Laravel 12 (PHP 8.2+)
- **Async jobs**: Laravel Queues + Redis
- **Database**: PostgreSQL
- **Media**: Spatie Media Library (collections + conversions + derived previews)
- **AI integration**: Prism (OpenRouter text + custom OpenRouter image provider)
- **Containerization**: Docker + docker-compose
- **Code quality**: Pest, PHPStan, Laravel Pint

## Local development

1. Create environment file:

```bash
cp .env.example .env
```

2. Start the stack:

```bash
make init
```

Common commands:

- `make up` / `make down`
- `make test`
- `make pint`
- `make phpstan`
- `make fpm-terminal`

## Configuration highlights

- **OpenRouter**: set `OPENROUTER_API_KEY` in `.env`
- **Moderation model**: `ORDER_MODERATION_MODEL` (default: `qwen/qwen3.5-9b`)
- **Input image optimization**:
  - `TRYON_INPUT_MAX_SIDE`
  - `TRYON_INPUT_QUALITY`
  - `TRYON_INPUT_FORMAT`

## Key implementation references

- **API entry points**: `routes/api/v1.php`
- **Order creation + enqueue**: `app/Services/Api/V1/Orders/OrderService.php`
- **Async job**: `app/Jobs/Orders/GenerateOrderResultImagesJob.php`
- **Pipeline orchestration**: `app/Services/Models/Orders/OrderService.php`
- **Moderation agent**: `app/Services/AI/Agents/Orders/ModerateOrderReferenceImagesAgent.php`
- **Generation agent**: `app/Services/AI/Agents/Orders/GenerateTryOnImagesAgent.php`
- **Try-on prompt**: `resources/views/prompts/order-try-on/generate-result-images.blade.php`
- **Media conversions**: `app/Models/Orders/Order.php`
