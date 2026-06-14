# Runlly Coexistence

Runlly provides the Docker-based development environment. OneAuthor coexists alongside it without modification.

## Architecture

```
┌─────────────────────────────────────┐
│           Host Machine (WSL)         │
│                                     │
│  ┌──────────┐    ┌───────────────┐  │
│  │  Runlly  │    │   OneAuthor   │  │
│  │  Docker  │    │   Laravel     │  │
│  │ Containers│   │   (local)     │  │
│  └──────────┘    └───────────────┘  │
│        │                │           │
│        ▼                ▼           │
│   PostgreSQL        SQLite          │
│   (Runlly DB)      (dev DB)         │
└─────────────────────────────────────┘
```

## Rules

1. **Do not touch Runlly containers.** OneAuthor uses its own SQLite/PostgreSQL connection.

2. **Ports.** Runlly may use port 5432 (PostgreSQL). OneAuthor dev uses SQLite by default — no port conflict.

3. **Environment.** OneAuthor's `.env` and Runlly's `docker-compose.yml` are independent. No shared volumes or networks.

4. **Development workflow:**
   ```bash
   # Start Runlly (separate terminal)
   cd /path/to/runlly && docker-compose up -d

   # Start OneAuthor dev server
   cd /path/to/blog && php artisan serve --port=8000
   ```

5. **Production path:** When deploying to VPS, OneAuthor connects to its own PostgreSQL instance with pgvector. Runlly is not part of production deployment.

## File Layout (Do Not Modify)

```
/home/elnez/
├── blog/                    # OneAuthor (do modify)
│   ├── .env
│   ├── database/
│   │   └── database.sqlite  # Dev database
│   └── ...
└── runlly/                  # Runlly Docker (do NOT modify)
    ├── docker-compose.yml
    └── ...
```
