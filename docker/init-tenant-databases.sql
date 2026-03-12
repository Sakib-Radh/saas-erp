-- Create tenant databases for each company
-- This script runs on first startup to create all necessary databases

-- Central database is already created by POSTGRES_DB

-- Create tenant databases (one per company)
CREATE DATABASE company_1_db;
CREATE DATABASE company_2_db;
CREATE DATABASE company_3_db;
CREATE DATABASE company_4_db;
CREATE DATABASE company_5_db;
CREATE DATABASE company_6_db;
CREATE DATABASE company_7_db;
CREATE DATABASE company_8_db;
CREATE DATABASE company_9_db;
CREATE DATABASE company_10_db;

-- Grant privileges
GRANT ALL PRIVILEGES ON DATABASE company_1_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_2_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_3_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_4_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_5_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_6_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_7_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_8_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_9_db TO postgres;
GRANT ALL PRIVILEGES ON DATABASE company_10_db TO postgres;
