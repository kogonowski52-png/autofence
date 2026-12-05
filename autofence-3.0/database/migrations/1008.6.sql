SET @af_query=IF(
    EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='af_catalog_products' AND index_name='af_catalog_seo_scope'),
    'SELECT 1',
    'CREATE INDEX af_catalog_seo_scope ON af_catalog_products(status,approved,category,slug)'
);
PREPARE af_schema_index FROM @af_query;
EXECUTE af_schema_index;
DEALLOCATE PREPARE af_schema_index;
