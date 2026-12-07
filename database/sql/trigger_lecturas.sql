-- =====================================================
-- AUTOMATIZACION: cada lectura nueva se evalua sola
--
-- INSERT INTO lecturas
--        -> trigger  trg_evaluar_lectura   (AFTER INSERT)
--        -> funcion  fn_procesar_lectura() (RETURNS TRIGGER)
--        -> procedimiento sp_evaluar_lectura(NEW.id)
--             * compara los valores del JSONB contra los limites
--             * inserta las alertas con su severidad
--             * marca la lectura Normal (4) o Alerta (5), procesado = TRUE
-- =====================================================

CREATE OR REPLACE FUNCTION fn_procesar_lectura()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    -- Solo las lecturas que aun no se han evaluado
    IF NOT NEW.procesado THEN
        CALL sp_evaluar_lectura(NEW.id);
    END IF;

    RETURN NULL;   -- AFTER trigger: el valor de retorno se ignora
END;
$$;

DROP TRIGGER IF EXISTS trg_evaluar_lectura ON lecturas;

CREATE TRIGGER trg_evaluar_lectura
AFTER INSERT ON lecturas
FOR EACH ROW
EXECUTE FUNCTION fn_procesar_lectura();
