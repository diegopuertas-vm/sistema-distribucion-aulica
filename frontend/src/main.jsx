import React from "react";
import { createRoot } from "react-dom/client";
import { BrowserRouter } from "react-router-dom";
import { ThemeProvider, createTheme, CssBaseline } from "@mui/material";
import { AuthProvider } from "./context/AuthContext";
import App from "./App";
import "./styles/main.scss";
const theme = createTheme({
	palette: {
		primary: { main: "#354393" },
		secondary: { main: "#287c91" },
		background: { default: "#f5f7fb" },
	},
	shape: { borderRadius: 8 },
	typography: { fontFamily: "Arial, sans-serif" },
});
createRoot(document.getElementById("root")).render(
	<ThemeProvider theme={theme}>
		<CssBaseline />
		<BrowserRouter>
			<AuthProvider>
				<App />
			</AuthProvider>
		</BrowserRouter>
	</ThemeProvider>,
);
