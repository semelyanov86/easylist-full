import type { Tool } from "@modelcontextprotocol/sdk/types.js";

// Helper to build tool definition
function tool(name: string, description: string, properties: Record<string, object> = {}, required: string[] = []): Tool {
  return {
    name,
    description,
    inputSchema: {
      type: "object" as const,
      properties,
      ...(required.length > 0 ? { required } : {}),
    },
  };
}

const str = (desc: string) => ({ type: "string", description: desc });
const int = (desc: string) => ({ type: "integer", description: desc });
const bool = (desc: string) => ({ type: "boolean", description: desc });
const arr = (desc: string) => ({ type: "array", description: desc, items: { type: "integer" } });
const strArr = (desc: string) => ({ type: "array", description: desc, items: { type: "string" } });
const oneOf = (desc: string, values: readonly string[]) => ({ type: "string", description: desc, enum: [...values] });

const JOB_INCLUDE = "Связи через запятую: contacts, comments, documents, tasks, company-info, skills, status, category";

// Белый список сортировки API: поле по возрастанию или с префиксом «-» по убыванию
const JOB_SORT_FIELDS = ["status", "title", "company_name", "location_city", "salary", "created_at", "updated_at"];
const JOB_SORT_VALUES = JOB_SORT_FIELDS.flatMap((field) => [field, `-${field}`]);

// Фильтры, сортировка и пагинация, общие для list-jobs и list-category-jobs (фильтры объединяются через AND)
const jobListParams: Record<string, object> = {
  include: str(`${JOB_INCLUDE}. Любой непустой include добавляет в ответ статус, категорию и навыки каждой вакансии`),
  page_number: int("Номер страницы (по умолчанию 1)"),
  page_size: int("Размер страницы (1-100, по умолчанию 15)"),
  sort: oneOf(
    "Сортировка; префикс «-» — по убыванию (по умолчанию -updated_at). status — в пользовательском порядке статусов; "
      + "пустые salary и location_city всегда в конце",
    JOB_SORT_VALUES,
  ),
  filter_search: str("Подстрока в title, company_name или location_city (без учёта регистра)"),
  filter_title: str("Подстрока в названии вакансии"),
  filter_company_name: str("Подстрока в названии компании"),
  filter_location_city: str("Подстрока в городе"),
  filter_status_id: int("ID статуса (см. list-job-statuses)"),
  filter_is_favorite: bool("true — только избранные, false — только не избранные"),
  filter_date_from: str("Дата создания от, включительно (YYYY-MM-DD)"),
  filter_date_to: str("Дата создания до, включительно (YYYY-MM-DD)"),
  filter_skill_id: int("ID навыка, который обязательно есть у вакансии (см. list-skills)"),
  filter_skill_ids: arr("ID навыков (до 100); режим совпадения задаёт filter_skills_match"),
  filter_skills_match: oneOf("Для filter_skill_ids: any — хотя бы один навык (по умолчанию), all — все навыки", ["any", "all"]),
};

// Поля вакансии для записи. Навыки — либо skill_ids, либо skills, не оба сразу
const jobWriteParams: Record<string, object> = {
  title: str("Название вакансии"),
  company_name: str("Название компании"),
  job_status_id: int("ID статуса (см. list-job-statuses)"),
  job_category_id: int("ID категории (см. list-job-categories)"),
  description: str("Описание вакансии"),
  job_url: str("URL вакансии"),
  resume_version_url: str("Ссылка на версию резюме, отправленную на вакансию"),
  salary: int("Зарплата"),
  location_city: str("Город"),
  is_favorite: bool("Избранная вакансия"),
  skill_ids: arr("ID существующих навыков (см. list-skills). Нельзя вместе со skills. Пустой массив удаляет все навыки"),
  skills: strArr(
    "Названия навыков (до 50 символов): существующие находятся без учёта регистра, новые создаются. "
      + "Нельзя вместе со skill_ids. Пустой массив удаляет все навыки",
  ),
};

export const tools: Tool[] = [
  // Auth
  tool("get-me", "Получить текущего авторизованного пользователя"),

  // Jobs
  tool("list-jobs", "Список вакансий с фильтрацией, сортировкой и пагинацией", {
    ...jobListParams,
    filter_job_category_id: int("ID категории (см. list-job-categories)"),
  }),

  tool(
    "create-job",
    "Создать новую вакансию. Навыки можно передать названиями (skills) — недостающие будут созданы",
    jobWriteParams,
    ["title", "company_name", "job_status_id", "job_category_id"],
  ),

  tool("show-job", "Детальный просмотр вакансии по ID. Статус, категория и навыки возвращаются всегда", {
    job_id: int("ID вакансии"),
    include: str(JOB_INCLUDE),
  }, ["job_id"]),

  tool(
    "update-job",
    "Частично обновить вакансию: меняются только переданные поля, остальные (включая навыки) остаются как есть. "
      + "skill_ids или skills заменяют весь набор навыков вакансии",
    { job_id: int("ID вакансии"), ...jobWriteParams },
    ["job_id"],
  ),

  tool("delete-job", "Удалить вакансию (soft delete)", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  tool("move-job-status", "Переместить вакансию в другой статус", {
    job_id: int("ID вакансии"),
    status_id: int("ID нового статуса (см. list-job-statuses)"),
  }, ["job_id", "status_id"]),

  tool("toggle-job-favorite", "Переключить статус избранного у вакансии", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  tool("share-job", "Сгенерировать публичную ссылку на вакансию", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  // Job Categories
  tool("list-job-categories", "Получить все категории вакансий пользователя с числом вакансий (jobs_count)"),

  tool("show-job-category", "Получить категорию вакансий по ID", {
    job_category_id: int("ID категории"),
  }, ["job_category_id"]),

  tool("list-category-jobs", "Получить вакансии из определённой категории: те же фильтры и сортировка, что у list-jobs", {
    job_category_id: int("ID категории"),
    ...jobListParams,
  }, ["job_category_id"]),

  // Job Statuses
  tool(
    "list-job-statuses",
    "Получить все статусы вакансий пользователя в его порядке, с числом вакансий (jobs_count) в каждом",
    {
      filter_job_category_id: int("Считать jobs_count только по этой категории; список статусов не сокращается"),
    },
  ),

  // Skills
  tool("list-skills", "Получить весь справочник навыков (тегов) пользователя с числом вакансий (jobs_count)", {
    filter_search: str("Подстрока в названии навыка (без учёта регистра)"),
    sort: oneOf("Сортировка по названию: title (по умолчанию) или -title", ["title", "-title"]),
  }),

  tool(
    "create-skill",
    "Создать навык (тег). Если навык с таким названием уже есть (без учёта регистра), возвращается существующий",
    { title: str("Название навыка (до 50 символов)") },
    ["title"],
  ),

  // Comments
  tool("list-job-comments", "Получить комментарии вакансии", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  tool("create-job-comment", "Добавить комментарий к вакансии", {
    job_id: int("ID вакансии"),
    body: str("Текст комментария (макс. 5000 символов)"),
  }, ["job_id", "body"]),

  // Documents
  tool("list-job-documents", "Получить документы вакансии", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  // Contacts
  tool("list-job-contacts", "Получить контакты вакансии", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  tool("create-job-contact", "Добавить контакт к вакансии", {
    job_id: int("ID вакансии"),
    first_name: str("Имя"),
    last_name: str("Фамилия"),
    position: str("Должность"),
    city: str("Город"),
    email: str("Email"),
    phone: str("Телефон"),
    description: str("Описание"),
    linkedin_url: str("LinkedIn URL"),
    facebook_url: str("Facebook URL"),
    whatsapp_url: str("WhatsApp URL"),
  }, ["job_id", "first_name", "last_name"]),

  tool("delete-job-contact", "Удалить контакт вакансии", {
    job_id: int("ID вакансии"),
    contact_id: int("ID контакта"),
  }, ["job_id", "contact_id"]),

  // Tasks
  tool("list-pending-tasks", "Получить незавершённые задачи текущего пользователя"),

  // Statistics
  tool("get-statistics", "Получить статистику дашборда: активности, задачи, избранные вакансии, воронка, навыки", {
    funnel_category_id: int("Фильтр воронки по категории вакансий"),
  }),

  // AI
  tool("analyze-company", "Запустить ИИ-анализ компании (фоновый процесс, требует Premium)", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  tool("find-contacts", "Запустить ИИ-поиск контактов для вакансии (фоновый процесс, требует Premium)", {
    job_id: int("ID вакансии"),
  }, ["job_id"]),

  // Folders
  tool("list-folders", "Получить все папки пользователя (для списков покупок)", {
    include: str("Допустимые значения: lists"),
  }),

  tool("create-folder", "Создать папку для списков покупок", {
    name: str("Название папки"),
    icon: str("Иконка папки"),
  }, ["name"]),

  tool("show-folder", "Показать папку по ID", {
    folder_id: int("ID папки"),
    include: str("Допустимые значения: lists"),
  }, ["folder_id"]),

  tool("update-folder", "Обновить папку", {
    folder_id: int("ID папки"),
    name: str("Название папки"),
    icon: str("Иконка папки"),
    order_column: int("Порядок сортировки"),
  }, ["folder_id"]),

  tool("delete-folder", "Удалить папку (каскадно удаляет списки и позиции)", {
    folder_id: int("ID папки"),
  }, ["folder_id"]),

  // Shopping Lists
  tool("list-shopping-lists", "Получить все списки покупок пользователя", {
    include: str("Допустимые значения: folder, items"),
  }),

  tool("create-shopping-list", "Создать список покупок", {
    folder_id: int("ID папки"),
    name: str("Название списка"),
    icon: str("Иконка списка"),
    is_public: bool("Публичный доступ"),
  }, ["folder_id", "name"]),

  tool("show-shopping-list", "Показать список покупок по ID", {
    list_id: int("ID списка"),
    include: str("Допустимые значения: folder, items"),
  }, ["list_id"]),

  tool("update-shopping-list", "Обновить список покупок", {
    list_id: int("ID списка"),
    name: str("Название списка"),
    icon: str("Иконка"),
    folder_id: int("ID папки"),
    is_public: bool("Публичный доступ"),
    order_column: int("Порядок сортировки"),
  }, ["list_id"]),

  tool("delete-shopping-list", "Удалить список покупок (каскадно удаляет позиции)", {
    list_id: int("ID списка"),
  }, ["list_id"]),

  tool("list-folder-shopping-lists", "Получить списки покупок из определённой папки", {
    folder_id: int("ID папки"),
  }, ["folder_id"]),

  tool("send-shopping-list-email", "Отправить список покупок по email", {
    list_id: int("ID списка"),
    email: str("Email получателя"),
  }, ["list_id", "email"]),

  // Shopping Items
  tool("list-shopping-items", "Получить все позиции покупок пользователя"),

  tool("create-shopping-item", "Создать позицию в списке покупок", {
    shopping_list_id: int("ID списка покупок"),
    name: str("Название позиции"),
    description: str("Описание"),
    quantity: int("Количество (мин. 1)"),
    quantity_type: str("Единица измерения (шт, кг, л и т.п.)"),
    price: int("Цена"),
    is_starred: bool("Помеченная позиция"),
    is_done: bool("Куплено"),
  }, ["shopping_list_id", "name"]),

  tool("show-shopping-item", "Показать позицию покупки по ID", {
    item_id: int("ID позиции"),
    include: str("Допустимые значения: list"),
  }, ["item_id"]),

  tool("update-shopping-item", "Обновить позицию покупки", {
    item_id: int("ID позиции"),
    name: str("Название"),
    description: str("Описание"),
    quantity: int("Количество"),
    quantity_type: str("Единица измерения"),
    price: int("Цена"),
    is_starred: bool("Помеченная"),
    is_done: bool("Куплено"),
    order_column: int("Порядок сортировки"),
  }, ["item_id"]),

  tool("delete-shopping-item", "Удалить позицию покупки", {
    item_id: int("ID позиции"),
  }, ["item_id"]),

  tool("list-shopping-list-items", "Получить позиции из определённого списка покупок", {
    list_id: int("ID списка покупок"),
  }, ["list_id"]),

  tool("delete-all-items", "Удалить все позиции из списка покупок", {
    list_id: int("ID списка покупок"),
  }, ["list_id"]),

  tool("uncross-all-items", "Снять все отметки (uncross) у позиций в списке покупок", {
    list_id: int("ID списка покупок"),
  }, ["list_id"]),
];
