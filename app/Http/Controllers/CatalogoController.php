<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// CRUD DE VEHICULOS Y EMPLEADOS
class CatalogoController extends Controller
{
    private const MENSAJES = [
        'required' => 'El campo :attribute es obligatorio.',
        'unique'   => 'Ya existe un registro con ese :attribute.',
        'email'    => 'El :attribute no es un correo válido.',
        'integer'  => 'El :attribute debe ser un número entero.',
        'numeric'  => 'El :attribute debe ser un número.',
        'between'  => 'El :attribute debe estar entre :min y :max.',
        'min'      => 'El :attribute es demasiado pequeño.',
        'max'      => 'El :attribute es demasiado largo.',
        'in'       => 'El :attribute no es válido.',
        'date'     => 'La :attribute no es una fecha válida.',
        'exists'   => 'El :attribute seleccionado no existe.',
    ];

    // ---------------- VEHICULOS ----------------
    public function listarVehiculos()
    {
        return response()->json([
            'vehiculos'    => FlotaController::consultaVehiculos()->get(),
            'empleados'    => DB::table('empleados')->where('estatus', '!=', 'Baja')
                                ->orderBy('nombre')->get(['id', 'nombre', 'apellidos', 'puesto']),
            'dispositivos' => DB::table('dispositivos')->orderBy('id')->get(['id', 'codigo']),
        ]);
    }

    public function guardarVehiculo(Request $request, ?int $id = null)
    {
        $datos = $request->validate([
            'numero_economico'   => ['required', 'string', 'max:20', Rule::unique('vehiculos')->ignore($id)],
            'placas'             => ['required', 'string', 'max:15', Rule::unique('vehiculos')->ignore($id)],
            'marca'              => 'required|string|max:40',
            'modelo'             => 'required|string|max:40',
            'anio'               => 'required|integer|between:1990,2100',
            'tipo'               => 'required|string|max:30',
            'color'              => 'nullable|string|max:30',
            'capacidad_tanque_l' => 'required|numeric|between:1,2000',
            'kilometraje'        => 'required|integer|min:0',
            'estatus'            => 'required|in:En ruta,Disponible,Mantenimiento,Fuera de servicio',
            'ruta'               => 'nullable|string|max:120',
            'id_empleado'        => ['nullable', 'integer', 'exists:empleados,id', Rule::unique('vehiculos')->ignore($id)],
            'id_dispositivo'     => ['nullable', 'integer', 'exists:dispositivos,id', Rule::unique('vehiculos')->ignore($id)],
        ], self::MENSAJES + [
            'id_empleado.unique'    => 'Ese conductor ya tiene otro vehículo asignado.',
            'id_dispositivo.unique' => 'Ese dispositivo IoT ya está instalado en otro vehículo.',
        ], [
            'numero_economico' => 'número económico', 'anio' => 'año',
            'capacidad_tanque_l' => 'capacidad del tanque', 'id_empleado' => 'conductor',
            'id_dispositivo' => 'dispositivo',
        ]);

        return $this->guardar('vehiculos', $datos, $id);
    }

    public function eliminarVehiculo(int $id)
    {
        return $this->eliminar('vehiculos', $id);
    }

    // ---------------- EMPLEADOS ----------------
    public function listarEmpleados()
    {
        return response()->json([
            'empleados' => DB::table('empleados AS e')
                ->leftJoin('vehiculos AS v', 'v.id_empleado', '=', 'e.id')
                ->orderBy('e.nombre')
                ->get(['e.*', 'v.id AS id_vehiculo', 'v.numero_economico AS vehiculo']),
            'hoy' => now('America/Mexico_City')->toDateString(),
        ]);
    }

    public function guardarEmpleado(Request $request, ?int $id = null)
    {
        $datos = $request->validate([
            'nombre'         => 'required|string|max:60',
            'apellidos'      => 'required|string|max:80',
            'puesto'         => 'required|string|max:40',
            'telefono'       => 'nullable|string|max:15',
            'correo'         => ['nullable', 'email', 'max:100', Rule::unique('empleados')->ignore($id)],
            'licencia'       => 'nullable|in:A,B,C,D,E',
            'licencia_vence' => 'nullable|date',
            'fecha_ingreso'  => 'required|date',
            'estatus'        => 'required|in:Activo,Vacaciones,Incapacidad,Baja',
        ], self::MENSAJES, [
            'licencia_vence' => 'fecha de vencimiento', 'fecha_ingreso' => 'fecha de ingreso',
        ]);

        return $this->guardar('empleados', $datos, $id);
    }

    public function eliminarEmpleado(int $id)
    {
        return $this->eliminar('empleados', $id);
    }

    // ---------------- COMUN ----------------
    private function guardar(string $tabla, array $datos, ?int $id)
    {
        if ($id === null) {
            $id = DB::table($tabla)->insertGetId($datos);
            return response()->json(['mensaje' => 'Registro creado', 'id' => $id], 201);
        }
        if (!DB::table($tabla)->where('id', $id)->exists()) {
            return response()->json(['mensaje' => 'Registro no encontrado'], 404);
        }
        DB::table($tabla)->where('id', $id)->update($datos);
        return response()->json(['mensaje' => 'Registro actualizado', 'id' => $id]);
    }

    private function eliminar(string $tabla, int $id)
    {
        $filas = DB::table($tabla)->where('id', $id)->delete();
        return $filas
            ? response()->json(['mensaje' => 'Registro eliminado'])
            : response()->json(['mensaje' => 'Registro no encontrado'], 404);
    }
}
