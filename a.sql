CREATE OR REPLACE FUNCTION ecommerce.fn_carrito_agregar(p_json jsonb)
 RETURNS integer
 LANGUAGE plpgsql
AS $function$
DECLARE
 v_car_id integer := ecommerce.fn_carrito_buscar(p_json);
 v_pro_id integer;
 v_actual integer;
 v_final integer;
 v_precio numeric;
 v_activo boolean;
BEGIN
 IF v_car_id IS NULL THEN
 INSERT INTO ecommerce.carritos (clw_id, car_huella)
 VALUES (CASE WHEN jsonb_typeof(p_json -> 'clw_id') = 'number' THEN (p_json ->> 'clw_id')::integer END,
 CASE WHEN jsonb_typeof(p_json -> 'clw_id') = 'number' THEN NULL ELSE lower(btrim(p_json ->> 'huella')) END)
 ON CONFLICT DO NOTHING
 RETURNING car_id INTO v_car_id;
 -- Otra petición lo creó al mismo tiempo
 v_car_id := coalesce(v_car_id, ecommerce.fn_carrito_buscar(p_json));
 END IF;

 -- Bloquea el carrito: dos "agregar" al mismo tiempo van uno tras otro y los dos suman (si no, cuando la línea
 -- todavía no existe, los dos leen "nada" y uno pisa la cantidad del otro)
 PERFORM 1 FROM ecommerce.carritos WHERE car_id = v_car_id FOR UPDATE;

 v_pro_id := CASE WHEN jsonb_typeof(p_json -> 'pro_id') = 'number' THEN (p_json ->> 'pro_id')::integer END;
 SELECT l.cal_cantidad INTO v_actual
 FROM ecommerce.carritos_lineas l
 WHERE l.car_id = v_car_id AND l.pro_id = v_pro_id
 FOR UPDATE;
 v_final := ecommerce.fn_carrito_validaciones(p_json, v_actual);

 -- El precio de este momento, en vivo desde el ERP.
 SELECT e.precio, ecommerce.fn_producto_se_vende(e.activo, e.precio, pp.ppr_activo) INTO v_precio, v_activo
 FROM ecommerce.fn_precios_erp_vivo(ARRAY[v_pro_id]) e
 LEFT JOIN inventarios.v_productos_proveedores_ganadoras pp ON pp.pro_id = e.pro_id;
 IF NOT COALESCE(v_activo, false) OR v_precio IS NULL THEN
 RAISE EXCEPTION 'PRODUCTO_NO_DISPONIBLE';
 END IF;

 -- Volver a agregarlo es aceptar el precio de ahora.
 INSERT INTO ecommerce.carritos_lineas (car_id, pro_id, cal_cantidad, cal_precio)
 VALUES (v_car_id, v_pro_id, v_final, v_precio)
 ON CONFLICT (car_id, pro_id) DO UPDATE SET cal_cantidad = EXCLUDED.cal_cantidad, cal_precio = EXCLUDED.cal_precio;

 UPDATE ecommerce.carritos SET car_fecha_modificacion = now() WHERE car_id = v_car_id;
 RETURN v_car_id;
END;
$function$;