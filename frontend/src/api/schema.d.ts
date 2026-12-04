export interface paths {
    "/admin/bersihkan-data": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        post: operations["admin.bersihkanData"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/cabang": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get: operations["cabang.index"];
        put?: never;
        post: operations["cabang.store"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/cabang/{id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get: operations["cabang.show"];
        put?: never;
        post?: never;
        delete: operations["cabang.destroy"];
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/cabang/{id}/ranking": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get: operations["cabang.ranking"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/cabang/{id}/catatan": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get: operations["cabang.catatan"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/dashboard/summary": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get: operations["dashboard.summary"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/cabang/{id}/export.xlsx": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get: operations["export.cabang"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/gabungan/export.xlsx": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get: operations["export.gabungan"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
}
export type webhooks = Record<string, never>;
export interface components {
    schemas: {
        CabangListResource: {
            items: components["schemas"]["CabangResource"][];
        };
        CabangResource: {
            id: number;
            nama: string;
            filename: string;
            uploaded_at: string;
            guide: number;
            total_belanja: number;
            catatan: number;
        };
        CatatanBarisResource: {
            baris: number;
            keterangan: string;
            isi_asli: string;
        };
        CatatanResource: {
            items: components["schemas"]["CatatanBarisResource"][];
            page: number;
            page_size: number;
            total_items: number;
        };
        DashboardResource: {
            cabang_terunggah: number;
            guide_unik: number;
            total_belanja: number;
            perlu_dicek: number;
        };
        DetailCabangResource: {
            id: number;
            nama: string;
            filename: string;
            uploaded_at: string;
            guide: number;
            total_belanja: number;
            catatan: number;
            belanja_tertinggi: number;
            guide_teratas: {
                telp: string;
                nama: string;
            } | null;
            rows_ok: number;
            rows_skipped: number;
            peringatan: string | null;
        };
        HasilBersihkanResource: {
            cabang_dihapus: number;
            baris_dihapus: number;
        };
        PeringkatResource: {
            rank: number;
            telp: string;
            nama: string;
            total: number;
        };
        RankingResource: {
            items: components["schemas"]["PeringkatResource"][];
            page: number;
            page_size: number;
            total_items: number;
            total_belanja: number;
        };
        UploadCabangRequest: {
            file: string;
            nama?: string | null;
            timpa?: "0" | "1" | "true" | "false" | null;
        };
    };
    responses: {
        KonfirmasiSalahException: {
            headers: {
                [name: string]: unknown;
            };
            content: {
                "application/json": {
                    detail: string;
                    code: string;
                };
            };
        };
        ValidationException: {
            headers: {
                [name: string]: unknown;
            };
            content: {
                "application/json": {
                    detail: string;
                    code: string;
                };
            };
        };
        FileBukanXlsxException: {
            headers: {
                [name: string]: unknown;
            };
            content: {
                "application/json": {
                    detail: string;
                    code: string;
                };
            };
        };
        FileTerlaluBesarException: {
            headers: {
                [name: string]: unknown;
            };
            content: {
                "application/json": {
                    detail: string;
                    code: string;
                };
            };
        };
        CabangSudahAdaException: {
            headers: {
                [name: string]: unknown;
            };
            content: {
                "application/json": {
                    detail: string;
                    code: string;
                };
            };
        };
        CabangTidakDitemukanException: {
            headers: {
                [name: string]: unknown;
            };
            content: {
                "application/json": {
                    detail: string;
                    code: string;
                };
            };
        };
        BelumAdaCabangException: {
            headers: {
                [name: string]: unknown;
            };
            content: {
                "application/json": {
                    detail: string;
                    code: string;
                };
            };
        };
    };
    parameters: never;
    requestBodies: never;
    headers: never;
    pathItems: never;
}
export type $defs = Record<string, never>;
export interface operations {
    "admin.bersihkanData": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["HasilBersihkanResource"];
                };
            };
            400: components["responses"]["KonfirmasiSalahException"];
            422: components["responses"]["ValidationException"];
        };
    };
    "cabang.index": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CabangListResource"];
                };
            };
        };
    };
    "cabang.store": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "multipart/form-data": components["schemas"]["UploadCabangRequest"];
            };
        };
        responses: {
            201: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["DetailCabangResource"];
                };
            };
            400: components["responses"]["FileBukanXlsxException"];
            409: components["responses"]["CabangSudahAdaException"];
            413: components["responses"]["FileTerlaluBesarException"];
            422: components["responses"]["ValidationException"];
        };
    };
    "cabang.show": {
        parameters: {
            query?: never;
            header?: never;
            path: {
                id: number;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["DetailCabangResource"];
                };
            };
            404: components["responses"]["CabangTidakDitemukanException"];
        };
    };
    "cabang.destroy": {
        parameters: {
            query?: never;
            header?: never;
            path: {
                id: number;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            204: {
                headers: {
                    [name: string]: unknown;
                };
                content?: never;
            };
            404: components["responses"]["CabangTidakDitemukanException"];
        };
    };
    "cabang.ranking": {
        parameters: {
            query?: {
                page?: number | null;
                page_size?: number | null;
                q?: string | null;
            };
            header?: never;
            path: {
                id: number;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["RankingResource"];
                };
            };
            404: components["responses"]["CabangTidakDitemukanException"];
            422: components["responses"]["ValidationException"];
        };
    };
    "cabang.catatan": {
        parameters: {
            query?: {
                page?: number | null;
                page_size?: number | null;
                q?: string | null;
            };
            header?: never;
            path: {
                id: number;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CatatanResource"];
                };
            };
            404: components["responses"]["CabangTidakDitemukanException"];
            422: components["responses"]["ValidationException"];
        };
    };
    "dashboard.summary": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["DashboardResource"];
                };
            };
        };
    };
    "export.cabang": {
        parameters: {
            query?: never;
            header?: never;
            path: {
                id: number;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet": string;
                };
            };
            404: components["responses"]["CabangTidakDitemukanException"];
        };
    };
    "export.gabungan": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            200: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet": string;
                };
            };
            409: components["responses"]["BelumAdaCabangException"];
        };
    };
}
