import assert from "node:assert/strict";
import { afterEach, beforeEach, describe, test } from "node:test";

import { ApiClient } from "../src/api-client.js";
import { tools } from "../src/tools/definitions.js";
import { handleTool } from "../src/tools/handlers.js";

interface RecordedRequest {
  method: string;
  path: string;
  query: [string, string][];
  body: unknown;
}

const BASE_URL = "https://easylist.test";
const originalFetch = globalThis.fetch;
let requests: RecordedRequest[] = [];

// Подменяем fetch: проверяем, какой HTTP-запрос инструмент отправляет в API
beforeEach(() => {
  requests = [];
  globalThis.fetch = async (input: string | URL | Request, init?: RequestInit): Promise<Response> => {
    const url = new URL(String(input));
    requests.push({
      method: init?.method ?? "GET",
      path: url.pathname,
      query: [...url.searchParams.entries()],
      body: typeof init?.body === "string" ? JSON.parse(init.body) : undefined,
    });
    return new Response(JSON.stringify({ data: [] }), { status: 200 });
  };
});

afterEach(() => {
  globalThis.fetch = originalFetch;
});

const api = new ApiClient(BASE_URL, "token");

async function call(name: string, args: Record<string, unknown> = {}): Promise<RecordedRequest> {
  await handleTool(api, name, args);
  assert.equal(requests.length, 1);
  return requests[0];
}

function toolByName(name: string) {
  const found = tools.find((definition) => definition.name === name);
  assert.ok(found, `Инструмент ${name} не найден`);
  return found;
}

describe("list-jobs", () => {
  test("передаёт новые фильтры, сортировку и навыки повторяемым ключом", async () => {
    const request = await call("list-jobs", {
      sort: "-salary",
      filter_title: "PHP",
      filter_company_name: "Siemens",
      filter_location_city: "Berlin",
      filter_skill_id: 3,
      filter_skill_ids: [1, 2],
      filter_skills_match: "all",
      filter_is_favorite: false,
      include: "skills,status",
    });

    assert.equal(request.method, "GET");
    assert.equal(request.path, "/api/v1/jobs");
    assert.deepEqual(request.query, [
      ["include", "skills,status"],
      ["sort", "-salary"],
      ["filter[title]", "PHP"],
      ["filter[company_name]", "Siemens"],
      ["filter[location_city]", "Berlin"],
      ["filter[is_favorite]", "false"],
      ["filter[skill_id]", "3"],
      ["filter[skill_ids][]", "1"],
      ["filter[skill_ids][]", "2"],
      ["filter[skills_match]", "all"],
    ]);
  });

  test("принимает filter_skill_ids строкой через запятую", async () => {
    const request = await call("list-jobs", { filter_skill_ids: "4, 5" });

    assert.deepEqual(request.query, [
      ["filter[skill_ids][]", "4"],
      ["filter[skill_ids][]", "5"],
    ]);
  });

  test("не передаёт пустой список навыков", async () => {
    const request = await call("list-jobs", { filter_skill_ids: [] });

    assert.deepEqual(request.query, []);
  });

  test("сортировка ограничена белым списком API", () => {
    const sort = toolByName("list-jobs").inputSchema.properties?.sort as { enum: string[] };

    assert.deepEqual(sort.enum, [
      "status", "-status", "title", "-title", "company_name", "-company_name", "location_city",
      "-location_city", "salary", "-salary", "created_at", "-created_at", "updated_at", "-updated_at",
    ]);
  });
});

test("list-category-jobs использует категорию из URL и те же фильтры", async () => {
  const request = await call("list-category-jobs", {
    job_category_id: 7,
    sort: "status",
    filter_skill_ids: [9],
  });

  assert.equal(request.path, "/api/v1/job-categories/7/jobs");
  assert.deepEqual(request.query, [
    ["sort", "status"],
    ["filter[skill_ids][]", "9"],
  ]);
});

test("create-job передаёт навыки названиями, ссылку на резюме и избранное", async () => {
  const request = await call("create-job", {
    title: "Senior PHP Developer",
    company_name: "Example GmbH",
    job_status_id: 1,
    job_category_id: 5,
    resume_version_url: "https://example.com/resume/v2",
    is_favorite: true,
    skills: ["PHP", "Laravel"],
  });

  assert.equal(request.method, "POST");
  assert.equal(request.path, "/api/v1/jobs");
  assert.deepEqual(request.body, {
    title: "Senior PHP Developer",
    company_name: "Example GmbH",
    job_status_id: 1,
    job_category_id: 5,
    resume_version_url: "https://example.com/resume/v2",
    is_favorite: true,
    skills: ["PHP", "Laravel"],
  });
});

describe("update-job", () => {
  test("частично обновляет вакансию через PATCH только переданными полями", async () => {
    const request = await call("update-job", { job_id: 42, salary: 95000 });

    assert.equal(request.method, "PATCH");
    assert.equal(request.path, "/api/v1/jobs/42");
    assert.deepEqual(request.body, { salary: 95000 });
  });

  test("пустой список навыков передаётся, чтобы очистить навыки", async () => {
    const request = await call("update-job", { job_id: 42, skills: [] });

    assert.deepEqual(request.body, { skills: [] });
  });

  test("обязателен только job_id", () => {
    assert.deepEqual(toolByName("update-job").inputSchema.required, ["job_id"]);
  });
});

test("list-job-statuses передаёт категорию для счётчиков", async () => {
  const request = await call("list-job-statuses", { filter_job_category_id: 5 });

  assert.equal(request.method, "GET");
  assert.equal(request.path, "/api/v1/job-statuses");
  assert.deepEqual(request.query, [["filter[job_category_id]", "5"]]);
});

test("list-skills передаёт поиск и сортировку", async () => {
  const request = await call("list-skills", { filter_search: "lara", sort: "-title" });

  assert.equal(request.method, "GET");
  assert.equal(request.path, "/api/v1/skills");
  assert.deepEqual(request.query, [
    ["filter[search]", "lara"],
    ["sort", "-title"],
  ]);
});

test("create-skill отправляет название навыка", async () => {
  const request = await call("create-skill", { title: "Laravel" });

  assert.equal(request.method, "POST");
  assert.equal(request.path, "/api/v1/skills");
  assert.deepEqual(request.body, { title: "Laravel" });
});

test("у каждого объявленного инструмента есть обработчик", async () => {
  for (const definition of tools) {
    await assert.doesNotReject(handleTool(api, definition.name, { job_id: 1 }), definition.name);
  }
});
