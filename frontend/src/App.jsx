import React, { useState, useEffect } from "react";
import {
	AppBar,
	Toolbar,
	Button,
	Stack,
	Typography,
	Container,
	Alert,
	Box,
} from "@mui/material";
import { Routes, Route, Link, Navigate, useNavigate } from "react-router-dom";
import { useAuth } from "./context/AuthContext";
import { api } from "./services/api";
import { Period } from "./components/Common";
import LoginPage from "./pages/LoginPage";
import PropuestasPage from "./pages/PropuestasPage";
import { CatalogPage, HistorialPage } from "./pages/CatalogPages";
import AuleroPage from "./pages/AuleroPage";
export default function App() {
	const { user, loading, error, logout } = useAuth(),
		nav = useNavigate();
	const [periodo, P] = useState(1),
		[periods, S] = useState(null),
		[err, E] = useState(""),
		[rev, R] = useState(0);
	const admin = user?.rol === "administrador",
		coord = user?.rol === "coordinador",
		spaces = user?.rol === "responsable_espacios";
	useEffect(() => {
		let active = true;
		S(null);
		if (admin || coord || spaces)
			api("periodos")
				.then((d) => {
					if (active) {
						S(d);
						P((p) =>
							d.some((x) => Number(x.id) === p)
								? p
								: Number(d[0]?.id || 1),
						);
					}
				})
				.catch((e) => active && E(e.message));
		return () => {
			active = false;
		};
	}, [user?.id, rev]);
	const state = periods?.find((x) => Number(x.id) === periodo)?.estado;
	const refresh = () => R((x) => x + 1);
	const links = [
		...(admin
			? [
					["/", "Panel"],
					["/propuestas", "Propuestas"],
					["/historial", "Historial"],
				]
			: []),
		...(admin || coord ? [["/solicitudes", "Encuentros"]] : []),
		...(admin || coord || spaces ? [["/aulas", "Aulas"]] : []),
		["/aulero", "Aulero"],
	];
	if (loading) return <Container>Recuperando sesión…</Container>;
	return (
		<>
			<AppBar position="static">
				<Toolbar sx={{ flexWrap: "wrap", gap: 1 }}>
					<Typography variant="h6" sx={{ mr: 2 }}>
						AULERO
					</Typography>
					{links.map(([to, label]) => (
						<Button
							key={to}
							color="inherit"
							component={Link}
							to={to}
						>
							{label}
						</Button>
					))}
					<Box sx={{ flexGrow: 1 }} />
					{user ? (
						<>
							<Typography variant="body2">
								{user.nombre} · {user.rol}
							</Typography>
							<Button
								color="inherit"
								onClick={async () => {
									try {
										await logout();
										nav("/login");
									} catch (e) {
										E(e.message);
									}
								}}
							>
								Salir
							</Button>
						</>
					) : (
						<Button color="inherit" component={Link} to="/login">
							Ingresar
						</Button>
					)}
				</Toolbar>
			</AppBar>
			<Container maxWidth="xl" sx={{ py: 3 }}>
				<Stack spacing={2}>
					{(err || error) && (
						<Alert severity="error">{err || error}</Alert>
					)}
					{user && (
						<Period
							value={periodo}
							onChange={P}
							periods={periods}
						/>
					)}
					<Routes>
						<Route
							path="/login"
							element={
								user ? (
									<Navigate to="/" replace />
								) : (
									<LoginPage />
								)
							}
						/>
						<Route
							path="/"
							element={
								admin ? (
									<PropuestasPage
										key={`dash-${periodo}`}
										dashboard
										periodo={periodo}
										periodState={state}
									/>
								) : (
									<Navigate
										to={
											coord
												? "/solicitudes"
												: spaces
													? "/aulas"
													: "/aulero"
										}
										replace
									/>
								)
							}
						/>
						<Route
							path="/propuestas"
							element={
								admin ? (
									<PropuestasPage
										key={periodo}
										periodo={periodo}
										periodState={state}
										onRefresh={refresh}
									/>
								) : (
									<Navigate to="/" replace />
								)
							}
						/>
						<Route
							path="/historial"
							element={
								admin ? (
									<HistorialPage periodo={periodo} />
								) : (
									<Navigate to="/" replace />
								)
							}
						/>
						<Route
							path="/solicitudes"
							element={
								admin || coord ? (
									<CatalogPage
										route="encuentros"
										periodo={periodo}
									/>
								) : (
									<Navigate to="/" replace />
								)
							}
						/>
						<Route
							path="/aulas"
							element={
								admin || coord || spaces ? (
									<CatalogPage
										route="aulas"
										periodo={periodo}
									/>
								) : (
									<Navigate to="/" replace />
								)
							}
						/>
						<Route
							path="/aulero"
							element={<AuleroPage periodo={periodo} />}
						/>
						<Route path="*" element={<Navigate to="/" replace />} />
					</Routes>
				</Stack>
			</Container>
		</>
	);
}
