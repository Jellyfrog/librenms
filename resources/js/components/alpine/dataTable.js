import Alpine from "alpinejs";
import {
    columnVisibilityFeature,
    createFilteredRowModel,
    createPaginatedRowModel,
    createSortedRowModel,
    createTable,
    filterFn_includesString,
    functionalUpdate,
    globalFilteringFeature,
    rowPaginationFeature,
    rowSortingFeature,
    sortFn_alphanumeric,
    sortFn_basic,
    sortFn_text,
    tableFeatures,
} from "@tanstack/alpine-table";

const features = tableFeatures({
    globalFilteringFeature,
    rowSortingFeature,
    rowPaginationFeature,
    columnVisibilityFeature,
    filteredRowModel: createFilteredRowModel(),
    sortedRowModel: createSortedRowModel(),
    paginatedRowModel: createPaginatedRowModel(),
    filterFns: { includesString: filterFn_includesString },
    sortFns: { alphanumeric: sortFn_alphanumeric, basic: sortFn_basic, text: sortFn_text },
});

// server mode tables reload on this interval, like bootgrid tables did
const REFRESH_INTERVAL = 300000;
// TanStack page size for "all rows", the server gets -1
const toPageSize = (perPage) => (Number(perPage) < 0 ? Number.MAX_SAFE_INTEGER : Number(perPage));

const storage = {
    get(key) {
        try {
            return JSON.parse(window.localStorage.getItem(key));
        } catch {
            return null;
        }
    },
    set(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch {
            // storage is a convenience, ignore private mode and quota errors
        }
    },
};

/**
 * Reads the column definitions from the x-data-table.column cells in the row template.
 *
 * @param {HTMLElement} root
 * @returns {Array<{id: string, label: string, sortable: boolean, searchable: boolean, hideable: boolean, visible: boolean, width: string|null, headerClass: string}>}
 */
function readColumns(root) {
    const template = root.querySelector("template[data-table-row]");
    if (!template) {
        throw new Error("x-data-table: no row template found");
    }

    return Array.from(template.content.querySelectorAll("[data-column]")).map((cell) => ({
        id: cell.dataset.column,
        label: cell.dataset.label ?? "",
        sortable: cell.dataset.sortable === "1",
        searchable: cell.dataset.searchable === "1",
        hideable: cell.dataset.hideable === "1",
        visible: cell.dataset.visible !== "0",
        width: cell.dataset.width || null,
        headerClass: cell.dataset.headerClass ?? "",
    }));
}

/**
 * Sortable, filterable, paginated table for the x-data-table blade component.
 *
 * Server mode: every sort, search, filter and page change POSTs to config.url:
 *   {...params, filter: {field: {op: value}}, sort: {column: "asc"|"desc"}, search, page, per_page (-1 = all)}
 *   and expects Laravel paginator json: {data: [...], current_page, last_page, per_page, total}
 *   The sort object is in priority order (shift+click adds a column).
 * Local mode (config.local): the rows are in the component's <script type="application/json" data-table-rows>,
 *   sorting, search and pagination run in the browser.
 *
 * @param {object} config see resources/views/components/data-table/index.blade.php
 */
export default function dataTable(config) {
    const local = config.local === true;
    const rowKey = config.rowKey ?? "id";
    const storageKey = config.name ? `librenms.data-table.${config.name}` : null;
    const saved = (storageKey && storage.get(storageKey)) || {};
    const perPageOptions = config.perPageOptions ?? [];
    // a saved page size only applies while the table still offers it
    const perPage = perPageOptions.includes(Number(saved.perPage)) ? Number(saved.perPage) : Number(config.perPage ?? 50);

    const state = Alpine.reactive({
        // bumped when data changes, the rows themselves stay out of Alpine's reactivity:
        // local mode sorts and searches every row, through a proxy that would track every field read
        version: 0,
        total: 0,
        sorting: Object.entries(config.sort ?? {}).map(([id, dir]) => ({ id, desc: dir === "desc" })),
        pagination: { pageIndex: 0, pageSize: toPageSize(perPage) },
        columnVisibility: {},
        filter: config.filter ?? {},
    });

    // x-for key and TanStack row id: rowKey, or the position when a row has no rowKey
    const rowId = (row, index) => (row[rowKey] === undefined || row[rowKey] === null ? `#${index}` : String(row[rowKey]));
    let data = [];
    let rowsById = new Map();
    const setData = (rows) => {
        data = rows;
        rowsById = new Map(rows.map((row, index) => [rowId(row, index), row]));
        state.version++;
    };
    let request = null;
    let refreshTimer = null;

    return {
        config,
        state,
        columns: [],
        table: null,
        perPage,
        search: "",
        loading: false,
        error: null,
        rowId,

        init() {
            const self = this;
            this.columns = readColumns(this.$root);
            this.columns.forEach((column) => {
                const visible = saved.columns?.[column.id] ?? column.visible;
                if (!visible) {
                    state.columnVisibility[column.id] = false;
                }
            });

            this.table = createTable({
                features,
                columns: this.columns.map((column) => ({
                    id: column.id,
                    accessorFn: (row) => row[column.id],
                    enableSorting: column.sortable,
                    enableHiding: column.hideable,
                    enableGlobalFilter: column.searchable,
                    sortFn: "alphanumeric",
                    sortUndefined: "last",
                })),
                get data() {
                    state.version; // dependency for Alpine effects that read the row model
                    return data;
                },
                get rowCount() {
                    return local ? undefined : state.total;
                },
                getRowId: rowId,
                manualSorting: !local,
                manualFiltering: !local,
                manualPagination: !local,
                // changed() resets the page itself, TanStack's deferred reset would undo a page change made right after
                autoResetPageIndex: false,
                enableMultiSort: true,
                enableSortingRemoval: true,
                globalFilterFn: "includesString",
                getColumnCanGlobalFilter: (column) => column.columnDef.enableGlobalFilter === true,
                state: {
                    get sorting() {
                        return state.sorting;
                    },
                    get pagination() {
                        return state.pagination;
                    },
                    get columnVisibility() {
                        return state.columnVisibility;
                    },
                    get globalFilter() {
                        return self.search;
                    },
                },
                onSortingChange: (updater) => {
                    state.sorting = functionalUpdate(updater, state.sorting);
                    this.changed(true);
                },
                onPaginationChange: (updater) => {
                    state.pagination = functionalUpdate(updater, state.pagination);
                    this.changed(false);
                },
                onColumnVisibilityChange: (updater) => {
                    // set only the changed keys, every cell's isVisible() depends on its own key
                    Object.entries(functionalUpdate(updater, { ...state.columnVisibility })).forEach(([id, visible]) => {
                        if (state.columnVisibility[id] !== visible) {
                            state.columnVisibility[id] = visible;
                        }
                    });
                    this.save();
                },
            });

            this.$watch("search", () => this.changed(true));
            this.$watch("perPage", (value) => {
                state.pagination = { pageIndex: 0, pageSize: toPageSize(value) };
                this.save();
                this.changed(false);
            });

            if (local) {
                setData(JSON.parse(this.$root.querySelector("script[data-table-rows]")?.textContent || "[]"));
            } else {
                this.load();
                refreshTimer = setInterval(() => {
                    if (!this.loading) {
                        this.load();
                    }
                }, REFRESH_INTERVAL);
            }
        },

        destroy() {
            clearInterval(refreshTimer);
            request?.abort();
        },

        /**
         * Rows on the current page, as sent by the server.
         * Returns the loaded row objects instead of TanStack's row.original: those are wrapped in a proxy
         * that makes every cell binding re-run (and every x-html re-render) on any table state change.
         * With stable objects x-for only moves rows and the cells stay untouched.
         */
        get rows() {
            // collect the ids first: an array returned through the table proxy (rows.map()) would wrap the row objects too
            const ids = [];
            this.table.getRowModel().rows.forEach((row) => ids.push(row.id));

            return ids.map((id) => rowsById.get(id));
        },

        get empty() {
            return this.table.getRowModel().rows.length === 0;
        },

        get total() {
            return local ? this.table.getPrePaginatedRowModel().rows.length : state.total;
        },

        get pageCount() {
            return Math.max(1, this.table.getPageCount());
        },

        get page() {
            return state.pagination.pageIndex + 1;
        },

        get firstItem() {
            return this.total === 0 ? 0 : state.pagination.pageIndex * state.pagination.pageSize + 1;
        },

        get lastItem() {
            return Math.min((state.pagination.pageIndex + 1) * state.pagination.pageSize, this.total);
        },

        isVisible(id) {
            return state.columnVisibility[id] !== false;
        },

        get visibleColumnCount() {
            return this.columns.filter((column) => this.isVisible(column.id)).length || 1;
        },

        toggleColumn(id) {
            // pass the new value: TanStack memoizes column.getIsVisible() on the visibility object, which is updated in place
            this.table.getColumn(id).toggleVisibility(!this.isVisible(id));
        },

        /** Click toggles the column sort, shift+click adds it to the sort (multi sort) */
        sortBy(id, event) {
            this.table.getColumn(id).getToggleSortingHandler()?.(event);
        },

        /** @returns {false|"asc"|"desc"} */
        sortDirection(id) {
            const sort = state.sorting.find((item) => item.id === id);

            return sort ? (sort.desc ? "desc" : "asc") : false;
        },

        /** 1 based position in a multi column sort, null when the column is not sorted or the only sort */
        sortPosition(id) {
            const index = state.sorting.findIndex((sort) => sort.id === id);

            return index === -1 || state.sorting.length < 2 ? null : index + 1;
        },

        goTo(page) {
            this.table.setPageIndex(Math.min(Math.max(page, 1), this.pageCount) - 1);
        },

        applyFilter(filter) {
            // nothing changed, skip the reload
            if (JSON.stringify(filter ?? {}) === JSON.stringify(state.filter)) {
                return;
            }
            state.filter = filter ?? {};
            this.changed(true);
        },

        /**
         * State changed, reset to the first page when the result set changed and reload in server mode.
         * @param {boolean} resetPage
         */
        changed(resetPage) {
            if (resetPage && state.pagination.pageIndex !== 0) {
                state.pagination = { ...state.pagination, pageIndex: 0 };
            }
            if (!local) {
                this.load();
            }
        },

        save() {
            if (!storageKey) {
                return;
            }
            const columns = {};
            this.columns.forEach((column) => {
                columns[column.id] = this.isVisible(column.id);
            });
            storage.set(storageKey, { perPage: Number(this.perPage), columns });
        },

        requestBody() {
            const body = {
                ...(config.params ?? {}),
                filter: state.filter,
                search: this.search,
                page: state.pagination.pageIndex + 1,
                per_page: Number(this.perPage),
            };
            // leave sort out when empty so the controller's default sort applies
            if (state.sorting.length) {
                body.sort = Object.fromEntries(state.sorting.map((sort) => [sort.id, sort.desc ? "desc" : "asc"]));
            }

            return body;
        },

        /**
         * Download the table as CSV from config.exportUrl with the table's params, filters, search and sort.
         * @param {boolean} page only the current page
         */
        exportCsv(page) {
            const { page: current, per_page: perPage, search, ...params } = this.requestBody();
            if (search) {
                params.search = search;
            }
            if (page) {
                Object.assign(params, { page: current, per_page: perPage });
            }

            window.open(window.axios.getUri({ url: new URL(config.exportUrl, window.location.href).toString(), params }), "_blank");
        },

        reload() {
            if (!local) {
                this.load();
            }
        },

        load() {
            request?.abort();
            const controller = (request = new AbortController());
            this.loading = true;
            this.error = null;

            return window.axios
                .post(config.url, this.requestBody(), { signal: controller.signal })
                .then(({ data: json }) => {
                    // rows were removed since the last load and the page is past the end, load the last page
                    if (json.total > 0 && json.current_page > json.last_page) {
                        state.pagination = { ...state.pagination, pageIndex: json.last_page - 1 };
                        request = null;
                        return this.load();
                    }
                    setData(json.data ?? []);
                    state.total = json.total ?? data.length;
                    if (json.current_page && json.current_page - 1 !== state.pagination.pageIndex) {
                        state.pagination = { ...state.pagination, pageIndex: json.current_page - 1 };
                    }
                })
                .catch((error) => {
                    if (!window.axios.isCancel(error)) {
                        // don't leave the previous result on screen as if it matched
                        setData([]);
                        state.total = 0;
                        this.error = error.response?.data?.message ?? config.lang?.request_failed ?? "Request failed";
                    }
                })
                .finally(() => {
                    if (request === controller) {
                        this.loading = false;
                        request = null;
                    }
                });
        },
    };
}
