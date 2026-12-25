import "server-only";
import { createClient, type Client } from "@libsql/client";
import { drizzle, type LibSQLDatabase } from "drizzle-orm/libsql";
import { env } from "@/lib/env";
import * as schema from "./schema";

type DB = LibSQLDatabase<typeof schema>;

const globalForDb = globalThis as unknown as { __db?: DB; __dbClient?: Client };

function create(): DB {
  const client = createClient({ url: env.DATABASE_URL, authToken: env.DATABASE_AUTH_TOKEN });
  globalForDb.__dbClient = client;
  return drizzle(client, { schema });
}

/** Single shared connection (survives dev hot reloads). */
export const db: DB = globalForDb.__db ?? (globalForDb.__db = create());
export { schema };
