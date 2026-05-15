# Postgres MCP Server Configuration

## Quick Start

The Postgres MCP server is automatically configured and running in `docker compose up`. It's accessible via SSE at `http://postgres-mcp:8000/sse`.

## What is Postgres MCP Pro?

Postgres MCP Pro is a Model Context Protocol server that provides AI agents with database analysis tools:

- **Database Health Analysis**: Monitor indexes, connections, buffer cache, vacuum health, replication, constraints, and sequences
- **Query Performance**: Get EXPLAIN plans, identify slow queries, analyze workload
- **Index Optimization**: Get automatic index recommendations using industry-standard algorithms
- **Safe SQL Execution**: Execute queries with read/write access control
- **Schema Intelligence**: Understand database structure for context-aware SQL generation

## Configuration

**File**: `mcp.json`
```json
{
    "mcpServers": {
        "postgres": {
            "type": "sse",
            "url": "http://postgres-mcp:8000/sse"
        }
    }
}
```

**Service Details**:
- Host: `postgres-mcp` (Docker internal hostname)
- Port: 8000 (exposed to host as well)
- Transport: SSE (Server-Sent Events)
- Mode: Unrestricted (development mode)

## Extensions

### Installed
- `pg_stat_statements`: Query execution statistics and performance analysis

### Optional
- `hypopg`: Hypothetical index simulation (requires compilation, not available on Alpine Linux)

To install hypopg on your system:
```bash
docker compose exec database psql -U app app -c "CREATE EXTENSION IF NOT EXISTS hypopg;"
```

## Usage Examples

### 1. Database Health Check
```
@mcp postgres
Check the health of my database and identify any issues.
```

### 2. Query Optimization
```
@mcp postgres
What are the slowest queries in my database? How can I speed them up?
```

### 3. Specific Query Analysis
```
@mcp postgres
Help me optimize this query:
SELECT alerts.* FROM alerts 
JOIN users ON alerts.user_id = users.id 
WHERE users.id = $1
```

### 4. Index Recommendations
```
@mcp postgres
Analyze my database workload and suggest indexes to improve performance.
```

### 5. Schema Exploration
```
@mcp postgres
List all tables in the database and show me the structure of the 'alerts' table.
```

## Available Tools

| Tool | Purpose |
|------|---------|
| `list_schemas` | List all database schemas |
| `list_objects` | List tables, views, sequences in a schema |
| `get_object_details` | Get table structure (columns, constraints, indexes) |
| `execute_sql` | Execute SQL queries (read/write in unrestricted mode) |
| `explain_query` | Get EXPLAIN plans with optional hypothetical indexes |
| `get_top_queries` | List slowest queries from pg_stat_statements |
| `analyze_workload_indexes` | Recommend indexes for resource-intensive queries |
| `analyze_query_indexes` | Get index recommendations for specific queries |
| `analyze_db_health` | Comprehensive database health checks |

## Development Commands

```bash
# View logs
docker compose logs postgres-mcp -f

# Check status
docker compose ps postgres-mcp

# Restart service
docker compose restart postgres-mcp

# Run migrations (creates pg_stat_statements extension)
docker compose exec php bin/console doctrine:migrations:migrate

# Connect to database directly
docker compose exec database psql -U app app
```

## Troubleshooting

### MCP Server Not Responding

Check logs:
```bash
docker compose logs postgres-mcp --tail=50
```

Expected output should show:
```
INFO:     Uvicorn running on http://0.0.0.0:8000
```

### Extension Not Available

If `pg_stat_statements` shows as unavailable:
```bash
# Check installed extensions
docker compose exec database psql -U app app -c "SELECT extname FROM pg_extension;"

# Run migrations to install
docker compose exec php bin/console doctrine:migrations:migrate
```

### Connection Issues

Verify the database is healthy:
```bash
docker compose ps database
```

Should show `(healthy)` status.

## Security Notes

### Unrestricted Mode (Current - Development Only)
- Full read/write access to database
- Can modify data and schema
- Suitable for development/testing only

### Production Considerations

To use restricted mode (read-only):
1. In `compose.yaml`, change MCP command to: `--access-mode=restricted`
2. This prevents data modifications and limits query execution time
3. Safe for connecting to production databases

## References

- [Postgres MCP Pro Repository](https://github.com/crystaldba/postgres-mcp)
- [Model Context Protocol Documentation](https://modelcontextprotocol.io/)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/16/)
