import React, { createContext, useContext, useEffect, useState } from "react";
import { api } from "../services/api";
const Auth = createContext(null);
export const useAuth = () => useContext(Auth);
export function AuthProvider({ children }) {
	const [user, setUser] = useState(null),
		[loading, setLoading] = useState(true),
		[error, setError] = useState("");
	useEffect(() => {
		api("me")
			.then(setUser)
			.catch((e) => {
				if (e.status !== 401) setError(e.message);
			})
			.finally(() => setLoading(false));
	}, []);
	async function login(correo, password) {
		setUser(await api("login", { body: { correo, password } }));
		setError("");
	}
	async function logout() {
		await api("logout", { body: {}, csrf: user.csrf });
		setUser(null);
	}
	async function request(route, options = {}) {
		try {
			return await api(route, { ...options, csrf: user?.csrf });
		} catch (e) {
			if (e.status === 401) setUser(null);
			throw e;
		}
	}
	return (
		<Auth.Provider value={{ user, loading, error, login, logout, request }}>
			{children}
		</Auth.Provider>
	);
}
