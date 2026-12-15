import React from "react";
import { Typography, Stack } from "@mui/material";
import { useData, Status, DataTable } from "../components/Common";
export function CatalogPage({ route, periodo }) {
	const { data, error } = useData(route, periodo);
	const aulas = route === "aulas";
	return (
		<Stack spacing={2}>
			<Typography variant="h4">
				{aulas ? "Infraestructura" : "Encuentros académicos"}
			</Typography>
			<Status error={error} loading={!data} />
			{data && (
				<DataTable
					rows={data}
					columns={
						aulas
							? [
									["id", "ID"],
									["nombre", "Aula"],
									["edificio", "Edificio"],
									["tipo", "Tipo"],
									["capacidad", "Capacidad"],
								]
							: [
									["id", "ID"],
									["asignatura", "Asignatura"],
									["nombre", "Encuentro"],
									["carrera_id", "Carrera (ID)"],
									["anio", "Año"],
									["cantidad_estudiantes", "Estudiantes"],
									["modalidad", "Modalidad"],
									["duracion_minutos", "Minutos"],
								]
					}
				/>
			)}
		</Stack>
	);
}
export function HistorialPage({ periodo }) {
	const { data, error } = useData("historial", periodo);
	return (
		<Stack spacing={2}>
			<Typography variant="h4">Historial administrativo</Typography>
			<Status error={error} loading={!data} />
			{data && (
				<DataTable
					rows={data}
					columns={[
						["id", "ID"],
						["asignacion_id", "Asignación"],
						["usuario", "Usuario"],
						["operacion", "Operación"],
						["fecha_hora", "Fecha"],
						[
							"detalle",
							"Detalle",
							(r) => (
								<details>
									<summary>Ver</summary>
									<pre>
										{typeof r.detalle === "string"
											? r.detalle
											: JSON.stringify(
													r.detalle,
													null,
													2,
												)}
									</pre>
								</details>
							),
						],
					]}
				/>
			)}
		</Stack>
	);
}
