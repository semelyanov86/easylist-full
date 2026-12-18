import { build } from "esbuild";
import { writeFileSync, readFileSync } from "fs";

// stdio-сервер для локальных клиентов и HTTP-сервер, который запускает прод (easylist-mcp)
const bundles = [
  { entry: "src/index.ts", outfile: "bundle/easylist-mcp.cjs" },
  { entry: "src/server-http.ts", outfile: "bundle/easylist-mcp-http.cjs" },
];

for (const { entry, outfile } of bundles) {
  await build({
    entryPoints: [entry],
    bundle: true,
    platform: "node",
    target: "node18",
    format: "cjs",
    outfile,
    minify: true,
  });

  const content = readFileSync(outfile, "utf-8");
  writeFileSync(outfile, `#!/usr/bin/env node\n${content}`);
  console.log(`Bundled → ${outfile}`);
}
