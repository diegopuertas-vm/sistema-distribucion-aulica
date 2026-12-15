import { defineConfig, loadEnv } from "vite";
import react from "@vitejs/plugin-react";
export default defineConfig(({ mode }) => {
	const env = loadEnv(mode, process.cwd(), "");
	return {
		plugins: [react()],
		server: {
			host: "localhost",
			port: 5173,
			strictPort: true,
			proxy: {
				"/sistema-distribucion-aulica/backend/public": {
					target: env.APACHE_TARGET || "http://localhost:8080",
					changeOrigin: true,
				},
			},
		},
	};
});
