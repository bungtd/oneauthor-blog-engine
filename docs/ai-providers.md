# AI Providers

OneAuthor supports multiple AI providers through a unified OpenAI-compatible API interface.

## Supported Providers

| Provider | Type | Base URL |
|----------|------|----------|
| DeepSeek | `deepseek` | `https://api.deepseek.com` |
| OpenAI | `openai` | `https://api.openai.com` |
| Gemini | `gemini` | `https://generativelanguage.googleapis.com` |
| Anthropic | `anthropic` | `https://api.anthropic.com` |
| OpenRouter | `openrouter` | `https://openrouter.ai/api` |
| Groq | `groq` | `https://api.groq.com` |
| Ollama | `ollama` | `http://localhost:11434` |
| Custom | `openai_compatible` | Any OpenAI-compatible endpoint |

## Configuring DeepSeek

1. Get an API key from [platform.deepseek.com](https://platform.deepseek.com)
2. Set environment variable: `DEEPSEEK_API_KEY=sk-...`
3. Or configure in the admin panel:
   - Go to `/admin/{blog_key}/ai/settings`
   - The DeepSeek provider is auto-created by `ai:seed`

## Adding a Custom OpenAI-Compatible Provider

1. In the admin panel, create a new provider with type `openai_compatible`
2. Set the base URL to your provider's endpoint
3. Enter the API key (it will be encrypted at rest)
4. Add models under that provider

## API Key Security

- API keys are encrypted using Laravel's encryption (APP_KEY)
- Keys are excluded from `toArray()` and `toJson()` output
- Keys are never logged or stored in execution logs
- The `getDecryptedApiKey()` accessor decrypts on-demand only

## Model Management

Models belong to providers. Each model has:
- `model_name` — the API model identifier (e.g., `deepseek-chat`)
- `display_name` — human-friendly name for admin UI
- `context_window` — token limit for the model
- `is_default` — whether this is the default for its provider
