-- ============================================================================
--  AdTablo. Менеджер рекламы для табло.
--  СУБД: Firebird / InterBase. Кодировка БД: WIN1251 (CHARACTER SET NONE).
--
--  Скрипт можно выполнить в isql:
--      isql -user SYSDBA -password masterkey localhost:C:\...\HL.fdb
--      SQL> INPUT 'C:\xampp\htdocs\cvs\modules\adtablo\sql\adtablo_firebird.sql';
--
--  Модуль также умеет создавать эти объекты сам: страница "Установка"
--  (adtablo/install). Скрипт и модуль используют один и тот же набор DDL.
-- ============================================================================

SET TERM ^ ;

-- ---------------------------------------------------------------------------
-- Параметры менеджера рекламы (таблица 1 ТЗ: ad_config / AD_SETTING)
-- ---------------------------------------------------------------------------
CREATE TABLE AD_SETTING (
    SETTING_NAME  VARCHAR(64)  CHARACTER SET NONE NOT NULL,
    SETTING_VALUE VARCHAR(255) CHARACTER SET NONE,
    UPDATED_AT    TIMESTAMP,
    CONSTRAINT PK_AD_SETTING PRIMARY KEY (SETTING_NAME)
)^

-- ---------------------------------------------------------------------------
-- Рекламные тексты (таблица 2 ТЗ: ad_messages).
-- Каждое объявление состоит из двух строк:
--   MESS_TOP / PARAMS_TOP       - верхняя строка и её параметры;
--   MESS_BOTTOM / PARAMS_BOTTOM - нижняя строка и её параметры.
-- PARAMS_* начинается с режима вывода:
--   fixed  - фиксированная надпись (команда text);
--   scroll - бегущая строка (команда scrolText),
-- далее может идти оформление, например "{color:#ffffff}".
-- ---------------------------------------------------------------------------
CREATE TABLE AD_MESSAGES (
    ID            INTEGER      NOT NULL,
    MESS_TOP      VARCHAR(255) CHARACTER SET NONE,
    PARAMS_TOP    VARCHAR(255) CHARACTER SET NONE,
    MESS_BOTTOM   VARCHAR(255) CHARACTER SET NONE,
    PARAMS_BOTTOM VARCHAR(255) CHARACTER SET NONE,
    CONSTRAINT PK_AD_MESSAGES PRIMARY KEY (ID)
)^

-- ---------------------------------------------------------------------------
-- Расписание показа (таблица 3 ТЗ: ad_taskList)
-- ID_TABLO - идентификатор табло, он же HL_PARAM.ID (ворота/комплект).
-- ---------------------------------------------------------------------------
CREATE TABLE AD_TASKLIST (
    ID        INTEGER  NOT NULL,
    ID_MESS   INTEGER,
    STARTDATE DATE,
    STOPDATE  DATE,
    STARTTIME TIME,
    STOPTIME  TIME,
    ISACTIVE  SMALLINT DEFAULT 1 NOT NULL,
    DURATION  INTEGER,
    ID_TABLO  INTEGER,
    CONSTRAINT PK_AD_TASKLIST PRIMARY KEY (ID)
)^

-- ---------------------------------------------------------------------------
-- Журнал вывода (таблица 4 ТЗ: ad_log)
-- START     - когда надпись выведена на табло;
-- INTERRUPT - когда показ прерван событием CVS (мьютекс табло);
-- EXTERNALMESS - текст, выведенный внешней системой (Id_task = NULL).
-- ---------------------------------------------------------------------------
CREATE TABLE AD_LOG (
    ID           INTEGER      NOT NULL,
    ID_TASK      INTEGER,
    START        TIMESTAMP,
    INTERRUPT    TIMESTAMP,
    EXTERNALMESS VARCHAR(255) CHARACTER SET NONE,
    ID_TABLO     INTEGER,
    CONSTRAINT PK_AD_LOG PRIMARY KEY (ID)
)^

CREATE INDEX AD_TASKLIST_ACTIVE ON AD_TASKLIST (ISACTIVE, ID_TABLO)^
CREATE INDEX AD_LOG_START_IDX   ON AD_LOG (START)^
CREATE INDEX AD_LOG_TABLO_IDX   ON AD_LOG (ID_TABLO, START)^

-- ---------------------------------------------------------------------------
-- Генераторы идентификаторов
-- ---------------------------------------------------------------------------
CREATE GENERATOR GEN_AD_MESSAGES_ID^
CREATE GENERATOR GEN_AD_TASKLIST_ID^
CREATE GENERATOR GEN_AD_LOG_ID^

-- ---------------------------------------------------------------------------
-- Триггеры: ID заполняется автоматически, если не задан явно.
-- ---------------------------------------------------------------------------
CREATE TRIGGER AD_MESSAGES_BI FOR AD_MESSAGES ACTIVE BEFORE INSERT POSITION 0
AS
BEGIN
    IF (NEW.ID IS NULL) THEN
        NEW.ID = GEN_ID(GEN_AD_MESSAGES_ID, 1);
END
^

CREATE TRIGGER AD_TASKLIST_BI FOR AD_TASKLIST ACTIVE BEFORE INSERT POSITION 0
AS
BEGIN
    IF (NEW.ID IS NULL) THEN
        NEW.ID = GEN_ID(GEN_AD_TASKLIST_ID, 1);
END
^

CREATE TRIGGER AD_LOG_BI FOR AD_LOG ACTIVE BEFORE INSERT POSITION 0
AS
BEGIN
    IF (NEW.ID IS NULL) THEN
        NEW.ID = GEN_ID(GEN_AD_LOG_ID, 1);
END
^

-- Начальные параметры, демонстрационные тексты и расписание создаёт страница
-- "Установка" (adtablo/install): они содержат русский текст и должны
-- записываться в кодировке БД.

SET TERM ; ^
