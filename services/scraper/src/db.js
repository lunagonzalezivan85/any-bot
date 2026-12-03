const mysql = require('mysql2/promise');

/**
 * Creates a MySQL2 connection pool wrapper with parameterized query support.
 * @param {object} dbConfig
 */
function createDb(dbConfig) {
  const pool = mysql.createPool({
    host: dbConfig.host,
    port: dbConfig.port,
    database: dbConfig.database,
    user: dbConfig.user,
    password: dbConfig.password,
    waitForConnections: true,
    connectionLimit: 5,
    namedPlaceholders: false,
  });

  return {
    async query(sql, params = []) {
      const [rows] = await pool.execute(sql, params);
      return rows;
    },
    async close() {
      await pool.end();
    },
  };
}

module.exports = { createDb };
