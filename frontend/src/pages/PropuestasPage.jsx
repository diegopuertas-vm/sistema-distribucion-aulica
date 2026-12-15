import React, { useState } from "react";
import {
	Alert,
	Button,
	Chip,
	Dialog,
	DialogTitle,
	DialogContent,
	DialogActions,
	MenuItem,
	Stack,
	TextField,
	Typography,
	Paper,
} from "@mui/material";
import { useAuth } from "../context/AuthContext";
import { useData, Status, DataTable } from "../components/Common";
export default function PropuestasPage({
	periodo,
	periodState,
	dashboard = false,
	onRefresh,
}) {
	const { request } = useAuth();
	const [rev, R] = useState(0),
		[busy, B] = useState(false),
		[error, E] = useState(""),
		[msg, M] = useState(""),
		[dialog, D] = useState(null);
	const p = useData("propuestas", periodo, rev),
		e = useData("encuentros", periodo, rev),
		a = useData("aulas", periodo, rev);
	const rows = p.data?.asignaciones || [],
		enc = e.data || [],
		rooms = a.data || [],
		byEnc = (id) => enc.find((x) => Number(x.id) === Number(id)),
		byRoom = (id) => rooms.find((x) => Number(x.id) === Number(id));
	const pending = enc.filter(
		(x) => !rows.some((y) => Number(y.encuentro_id) === Number(x.id)),
	);
	const open = periodState === "abierto";
	async function action(route, body = {}) {
		B(true);
		E("");
		M("");
		try {
			await request(route, { periodo, body });
			M("Operación completada: " + route);
			D(null);
			R((x) => x + 1);
			onRefresh?.();
		} catch (e) {
			E(e.message);
		} finally {
			B(false);
		}
	}
	const ready = !!(p.data && e.data && a.data);
	return (
		<Stack spacing={2}>
			<Typography variant="h4">
				{dashboard ? "Panel de distribución" : "Gestión de propuestas"}
			</Typography>
			<Status error={p.error || e.error || a.error} loading={!ready} />
			{error && (
				<Alert severity="error" sx={{ whiteSpace: "pre-wrap" }}>
					{error}
				</Alert>
			)}
			{msg && <Alert severity="success">{msg}</Alert>}
			{ready && (
				<>
					<div className="metrics">
						{[
							["Encuentros", enc.length],
							["Asignados", rows.length],
							[
								"Aprobados / confirmados",
								rows.filter((x) =>
									["aprobada", "confirmada"].includes(
										x.estado,
									),
								).length,
							],
							["Pendientes", pending.length],
						].map(([l, v]) => (
							<Paper
								variant="outlined"
								key={l}
								className="metric"
							>
								<Typography color="text.secondary">
									{l}
								</Typography>
								<Typography variant="h3">{v}</Typography>
							</Paper>
						))}
					</div>
					{!dashboard && (
						<>
							<Stack direction="row" flexWrap="wrap" gap={1}>
								<Button
									disabled={busy || !open}
									variant="contained"
									onClick={() => action("generar")}
								>
									Generar
								</Button>
								<Button
									disabled={busy || !open}
									onClick={() => action("recalcular")}
								>
									Recalcular
								</Button>
								<Button
									disabled={
										busy ||
										!open ||
										!rows.length ||
										pending.length > 0 ||
										rows.some(
											(x) => x.estado !== "aprobada",
										)
									}
									onClick={() => D({ op: "confirmar" })}
								>
									Confirmar
								</Button>
								<Button
									disabled={
										busy || periodState !== "confirmado"
									}
									onClick={() => D({ op: "publicar" })}
								>
									Publicar
								</Button>
							</Stack>
							<DataTable
								rows={rows}
								columns={[
									[
										"encuentro_id",
										"Asignatura",
										(r) =>
											byEnc(r.encuentro_id)?.asignatura ||
											r.encuentro_id,
									],
									[
										"aula_id",
										"Aula",
										(r) =>
											byRoom(r.aula_id)?.nombre ||
											r.aula_id,
									],
									[
										"dia",
										"Día",
										(r) =>
											[
												"",
												"Lun",
												"Mar",
												"Mié",
												"Jue",
												"Vie",
											][r.dia],
									],
									["inicio", "Inicio"],
									["fin", "Fin"],
									["puntuacion", "Puntuación"],
									[
										"estado",
										"Estado",
										(r) => (
											<Chip
												size="small"
												label={r.estado}
											/>
										),
									],
									[
										"acciones",
										"Acciones",
										(r) => (
											<Stack
												direction="row"
												flexWrap="wrap"
											>
												<Button
													size="small"
													disabled={
														busy ||
														!open ||
														r.estado !== "propuesta"
													}
													onClick={() =>
														action("aprobar", {
															id: r.id,
														})
													}
												>
													Aprobar
												</Button>
												<Button
													size="small"
													disabled={busy || !open}
													onClick={() =>
														D({
															op: "rechazar",
															id: r.id,
														})
													}
												>
													Rechazar
												</Button>
												<Button
													size="small"
													disabled={busy || !open}
													onClick={() =>
														D({
															op: "modificar",
															id: r.id,
															aula_id: r.aula_id,
															dia: r.dia,
															inicio: r.inicio.slice(
																0,
																5,
															),
															fin: r.fin.slice(
																0,
																5,
															),
														})
													}
												>
													Editar
												</Button>
											</Stack>
										),
									],
								]}
							/>
							<Typography variant="h6">
								Encuentros pendientes
							</Typography>
							<DataTable
								rows={pending}
								columns={[
									["id", "ID"],
									["asignatura", "Asignatura"],
									["cantidad_estudiantes", "Estudiantes"],
								]}
							/>
							<Typography variant="h6">
								Resultados de la última generación
							</Typography>
							<Alert severity="info">
								Los conflictos y alternativas corresponden al
								momento del cálculo. Las alternativas deben
								revalidarse antes de aplicarlas.
							</Alert>
							<DataTable
								rows={p.data.resultados || []}
								columns={[
									[
										"encuentro_id",
										"Asignatura",
										(r) =>
											byEnc(r.encuentro_id)?.asignatura ||
											r.encuentro_id,
									],
									["estado", "Resultado"],
									[
										"detalle",
										"Evaluación",
										(r) => (
											<details>
												<summary>
													{r.detalle?.validas ?? 0}{" "}
													válidas /{" "}
													{r.detalle?.evaluadas ?? 0}{" "}
													evaluadas
												</summary>
												<pre>
													{JSON.stringify(
														r.detalle?.conflictos,
														null,
														2,
													)}
												</pre>
												{(
													r.detalle?.alternativas ||
													[]
												).map((alt, i) => {
													const current = rows.find(
														(x) =>
															Number(
																x.encuentro_id,
															) ===
															Number(
																r.encuentro_id,
															),
													);
													return (
														<Stack
															key={i}
															direction="row"
															alignItems="center"
														>
															<span>
																{
																	byRoom(
																		alt.aula_id,
																	)?.nombre
																}{" "}
																· día {alt.dia}{" "}
																· {alt.inicio}–
																{alt.fin} ·{" "}
																{alt.puntuacion}
															</span>
															<Button
																disabled={
																	!current ||
																	!open ||
																	busy
																}
																onClick={() =>
																	D({
																		op: "modificar",
																		id: current.id,
																		aula_id:
																			alt.aula_id,
																		dia: alt.dia,
																		inicio: alt.inicio.slice(
																			0,
																			5,
																		),
																		fin: alt.fin.slice(
																			0,
																			5,
																		),
																	})
																}
															>
																Usar
															</Button>
														</Stack>
													);
												})}
											</details>
										),
									],
								]}
							/>
						</>
					)}
				</>
			)}
			<Dialog open={!!dialog} onClose={() => !busy && D(null)} fullWidth>
				<DialogTitle>{dialog?.op}</DialogTitle>
				<DialogContent>
					<Stack spacing={2} sx={{ pt: 1 }}>
						{dialog?.op === "modificar" ? (
							<>
								<TextField
									select
									label="Aula"
									value={dialog.aula_id}
									onChange={(ev) =>
										D({
											...dialog,
											aula_id: Number(ev.target.value),
										})
									}
								>
									{rooms.map((x) => (
										<MenuItem
											key={x.id}
											value={Number(x.id)}
										>
											{x.edificio} / {x.nombre}
										</MenuItem>
									))}
								</TextField>
								<TextField
									select
									label="Día"
									value={dialog.dia}
									onChange={(ev) =>
										D({
											...dialog,
											dia: Number(ev.target.value),
										})
									}
								>
									{[
										"Lunes",
										"Martes",
										"Miércoles",
										"Jueves",
										"Viernes",
									].map((x, i) => (
										<MenuItem key={x} value={i + 1}>
											{x}
										</MenuItem>
									))}
								</TextField>
								{["inicio", "fin"].map((k) => (
									<TextField
										key={k}
										type="time"
										label={k}
										value={dialog[k]}
										onChange={(ev) =>
											D({
												...dialog,
												[k]: ev.target.value,
											})
										}
										slotProps={{
											inputLabel: { shrink: true },
										}}
									/>
								))}
							</>
						) : (
							<Typography>
								¿Confirmás la operación {dialog?.op}? La
								publicación y confirmación no permiten
								reapertura en esta versión.
							</Typography>
						)}
						{error && <Alert severity="error">{error}</Alert>}
					</Stack>
				</DialogContent>
				<DialogActions>
					<Button disabled={busy} onClick={() => D(null)}>
						Cancelar
					</Button>
					<Button
						disabled={busy}
						onClick={() => {
							const { op, ...body } = dialog;
							action(op, body);
						}}
					>
						Aceptar
					</Button>
				</DialogActions>
			</Dialog>
		</Stack>
	);
}
