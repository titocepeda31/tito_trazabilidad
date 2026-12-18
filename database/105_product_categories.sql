-- RT022: optional product categories, tenant-scoped.
USE maderas7_ttrazabilidad;
CREATE TABLE IF NOT EXISTS product_categories (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 business_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_product_category_scope (business_id,id),
 UNIQUE KEY uq_product_category_name (business_id,name),
 CONSTRAINT fk_product_category_business FOREIGN KEY (business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @q=IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='products' AND COLUMN_NAME='category_id'),
 'SELECT ''category_id already exists''',
 'ALTER TABLE products ADD COLUMN category_id BIGINT UNSIGNED NULL');
PREPARE cat105 FROM @q; EXECUTE cat105; DEALLOCATE PREPARE cat105;
SET @q=IF(EXISTS(SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME='products' AND CONSTRAINT_NAME='fk_product_category_scope'),
 'SELECT ''category FK already exists''',
 'ALTER TABLE products ADD CONSTRAINT fk_product_category_scope FOREIGN KEY (business_id,category_id) REFERENCES product_categories(business_id,id)');
PREPARE cat105 FROM @q; EXECUTE cat105; DEALLOCATE PREPARE cat105;
SET @q=NULL;
