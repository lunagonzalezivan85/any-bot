import mysql from 'mysql2/promise';

/**
 * Crea el pool MySQL usando mysql2/promise.
 */
export function createDbPool(dbConfig) {
    return mysql.createPool(dbConfig);
}
