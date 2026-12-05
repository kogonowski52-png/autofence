SET @af_query = IF(
  EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='quote_requests' AND index_name='af_quote_created'),
  'SET @af_index_present = 1',
  'CREATE INDEX af_quote_created ON quote_requests(created_at,id)'
);
PREPARE af_schema_index FROM @af_query;
EXECUTE af_schema_index;
DEALLOCATE PREPARE af_schema_index;

SET @af_query = IF(
  EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='af_sales_offers' AND index_name='af_offer_created'),
  'SET @af_index_present = 1',
  'CREATE INDEX af_offer_created ON af_sales_offers(created_at,status)'
);
PREPARE af_schema_index FROM @af_query;
EXECUTE af_schema_index;
DEALLOCATE PREPARE af_schema_index;

SET @af_query = IF(
  EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='af_sales_events' AND index_name='af_event_period'),
  'SET @af_index_present = 1',
  'CREATE INDEX af_event_period ON af_sales_events(entity,event_key,created_at)'
);
PREPARE af_schema_index FROM @af_query;
EXECUTE af_schema_index;
DEALLOCATE PREPARE af_schema_index;
