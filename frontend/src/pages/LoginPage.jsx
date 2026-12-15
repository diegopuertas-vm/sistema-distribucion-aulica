import React, { useState } from "react";
import {
	Alert,
	Button,
	Paper,
	Stack,
	TextField,
	Typography,
} from "@mui/material";
import { useAuth } from "../context/AuthContext";
import { useNavigate } from "react-router-dom";
export default function LoginPage() {
	const { login } = useAuth(),
		nav = useNavigate();
	const [correo, C] = useState(""),
		[password, P] = useState(""),
		[error, E] = useState(""),
		[busy, B] = useState(false);
	return (
		<Paper className="login" variant="outlined">
			<Stack
				component="form"
				spacing={2}
				onSubmit={async (e) => {
					e.preventDefault();
					B(true);
					E("");
					try {
						await login(correo, password);
						nav("/");
					} catch (e) {
						E(e.message);
					} finally {
						B(false);
					}
				}}
			>
				<Typography variant="h4">Iniciar sesión</Typography>
				<Typography color="text.secondary">
					Sistema de distribución de espacios áulicos
				</Typography>
				{error && <Alert severity="error">{error}</Alert>}
				<TextField
					required
					type="email"
					label="Correo"
					value={correo}
					onChange={(e) => C(e.target.value)}
					autoComplete="username"
				/>
				<TextField
					required
					type="password"
					label="Contraseña"
					value={password}
					onChange={(e) => P(e.target.value)}
					autoComplete="current-password"
				/>
				<Button type="submit" variant="contained" disabled={busy}>
					Ingresar
				</Button>
			</Stack>
		</Paper>
	);
}
