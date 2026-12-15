import React, { useState } from "react";
import {
	Alert,
	Stack,
	Typography,
	TextField,
	MenuItem,
	Paper,
} from "@mui/material";
import { useData, Status } from "../components/Common";
import { useAuth } from "../context/AuthContext";
const mins = (s) => Number(s.slice(0, 2)) * 60 + Number(s.slice(3, 5));
const days = ["Lunes", "Martes", "Miércoles", "Jueves", "Viernes"];
function Grid({ rows }) {
	return (
		<Paper variant="outlined" className="week-scroll">
			<div className="week">
				<div className="week-head">Hora</div>
				{days.map((d) => (
					<div key={d} className="week-head">
						{d}
					</div>
				))}
				<div className="hours">
					{Array.from({ length: 28 }, (_, i) => (
						<div key={i}>
							{String(8 + Math.floor(i / 2)).padStart(2, "0")}:
							{i % 2 ? "30" : "00"}
						</div>
					))}
				</div>
				{days.map((d, i) => {
					const day = rows.filter((r) => Number(r.dia) === i + 1);
					return (
						<div className="day" key={d}>
							{day.map((r, j) => (
								<div
									key={r.id ?? j}
									className="class-event"
									style={{
										top: ((mins(r.inicio) - 480) / 30) * 32,
										height:
											((mins(r.fin) - mins(r.inicio)) /
												30) *
												32 -
											2,
									}}
								>
									<strong>{r.asignatura}</strong>
									<small>
										{r.inicio.slice(0, 5)}–
										{r.fin.slice(0, 5)} · {r.edificio} /{" "}
										{r.aula}
									</small>
									<small>
										{r.carrera} · Año {r.anio}
									</small>
								</div>
							))}
						</div>
					);
				})}
			</div>
		</Paper>
	);
}
function Published({ periodo }) {
	const { data, error } = useData("aulero", periodo);
	return (
		<>
			<Status error={error} loading={!data} />
			{data && <Schedule rows={data} />}
		</>
	);
}
function Draft({ periodo }) {
	const p = useData("propuestas", periodo),
		e = useData("encuentros", periodo),
		a = useData("aulas", periodo);
	return (
		<>
			<Status
				error={p.error || e.error || a.error}
				loading={!p.data || !e.data || !a.data}
			/>
			{p.data && e.data && a.data && (
				<Schedule
					rows={p.data.asignaciones.map((r) => {
						const en =
								e.data.find(
									(x) =>
										Number(x.id) === Number(r.encuentro_id),
								) || {},
							au =
								a.data.find(
									(x) => Number(x.id) === Number(r.aula_id),
								) || {};
						return {
							...r,
							asignatura: en.asignatura || String(r.encuentro_id),
							carrera: `Carrera ${en.carrera_id}`,
							anio: en.anio,
							edificio: au.edificio,
							aula: au.nombre,
						};
					})}
				/>
			)}
		</>
	);
}
function Schedule({ rows }) {
	const [mode, M] = useState("aula"),
		[selected, S] = useState("");
	const key = (r) =>
		mode === "aula"
			? `${r.edificio} / ${r.aula}`
			: `${r.carrera} / Año ${r.anio}`;
	const options = [...new Set(rows.map(key))].sort();
	const chosen = options.includes(selected) ? selected : options[0] || "";
	return (
		<Stack spacing={2}>
			{!rows.length ? (
				<Alert severity="info">
					No hay horarios disponibles para este período.
				</Alert>
			) : (
				<>
					<Stack direction="row" gap={2} flexWrap="wrap">
						<TextField
							select
							label="Vista"
							value={mode}
							onChange={(e) => {
								M(e.target.value);
								S("");
							}}
						>
							<MenuItem value="aula">Edificio y aula</MenuItem>
							<MenuItem value="carrera">Carrera y año</MenuItem>
						</TextField>
						<TextField
							select
							label="Grupo"
							value={chosen}
							onChange={(e) => S(e.target.value)}
							sx={{ minWidth: 220 }}
						>
							{options.map((x) => (
								<MenuItem key={x} value={x}>
									{x}
								</MenuItem>
							))}
						</TextField>
					</Stack>
					<Grid rows={rows.filter((r) => key(r) === chosen)} />
				</>
			)}
		</Stack>
	);
}
export default function AuleroPage({ periodo }) {
	const { user } = useAuth();
	const [draft, D] = useState(false);
	return (
		<Stack spacing={2}>
			<Typography variant="h4">Aulero semanal</Typography>
			{user?.rol === "administrador" && (
				<TextField
					select
					label="Distribución"
					value={draft ? "draft" : "public"}
					onChange={(e) => D(e.target.value === "draft")}
				>
					<MenuItem value="public">Publicada</MenuItem>
					<MenuItem value="draft">Vigente (administrativa)</MenuItem>
				</TextField>
			)}
			{draft && user?.rol === "administrador" ? (
				<Draft periodo={periodo} />
			) : (
				<Published periodo={periodo} />
			)}
		</Stack>
	);
}
