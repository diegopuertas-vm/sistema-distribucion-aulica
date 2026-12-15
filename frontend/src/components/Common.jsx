import React, { useEffect, useState } from "react";
import {
	Alert,
	Box,
	CircularProgress,
	MenuItem,
	TextField,
	Table,
	TableHead,
	TableBody,
	TableRow,
	TableCell,
	TableContainer,
	Paper,
} from "@mui/material";
import { useAuth } from "../context/AuthContext";
export function useData(route, periodo, revision = 0) {
	const { user } = useAuth();
	const [data, setData] = useState(null),
		[error, setError] = useState("");
	useEffect(() => {
		let active = true;
		setData(null);
		setError("");
		import("../services/api")
			.then(({ api }) => api(route, { periodo }))
			.then((d) => {
				if (active) setData(d);
			})
			.catch((e) => {
				if (active) setError(e.message);
			});
		return () => {
			active = false;
		};
	}, [route, periodo, revision, user?.id]);
	return { data, error };
}
export function Status({ error, loading }) {
	return error ? (
		<Alert severity="error">{error}</Alert>
	) : loading ? (
		<CircularProgress size={26} />
	) : null;
}
export function Period({ value, onChange, periods }) {
	return periods ? (
		<TextField
			select
			label="Período académico"
			size="small"
			value={value}
			onChange={(e) => onChange(Number(e.target.value))}
			sx={{ minWidth: 230 }}
		>
			{periods.map((p) => (
				<MenuItem key={p.id} value={Number(p.id)}>
					{p.nombre} · {p.estado}
				</MenuItem>
			))}
		</TextField>
	) : (
		<TextField
			type="number"
			label="ID del período publicado"
			size="small"
			value={value}
			onChange={(e) => onChange(Math.max(1, Number(e.target.value) || 1))}
		/>
	);
}
export function DataTable({ rows, columns }) {
	return (
		<TableContainer component={Paper} variant="outlined">
			<Table size="small">
				<TableHead>
					<TableRow>
						{columns.map(([k, l]) => (
							<TableCell key={k}>{l}</TableCell>
						))}
					</TableRow>
				</TableHead>
				<TableBody>
					{rows.map((r, i) => (
						<TableRow key={r.id ?? i}>
							{columns.map(([k, l, render]) => (
								<TableCell key={k}>
									{render ? render(r) : String(r[k] ?? "—")}
								</TableCell>
							))}
						</TableRow>
					))}
					{!rows.length && (
						<TableRow>
							<TableCell colSpan={columns.length}>
								Sin registros
							</TableCell>
						</TableRow>
					)}
				</TableBody>
			</Table>
		</TableContainer>
	);
}
