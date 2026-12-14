-- ============================================================================
--  AdTablo: удаление объектов модуля.
--  ВНИМАНИЕ: удаляются таблицы и все данные журнала/расписания/текстов.
--  Используйте только для чистой переустановки.
--
--  isql -user SYSDBA -password masterkey localhost:C:\...\HL.fdb
--  SQL> INPUT 'C:\xampp\htdocs\cvs\modules\adtablo\sql\adtablo_firebird_drop.sql';
-- ============================================================================

SET TERM ^ ;

DROP TABLE AD_LOG^
DROP TABLE AD_MESSAGES^
DROP TABLE AD_TASKLIST^
DROP TABLE AD_SETTING^

DROP GENERATOR GEN_AD_MESSAGES_ID^
DROP GENERATOR GEN_AD_TASKLIST_ID^
DROP GENERATOR GEN_AD_LOG_ID^

SET TERM ; ^
