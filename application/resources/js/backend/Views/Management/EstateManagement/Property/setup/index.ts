/**
 * Property Module Setup Configuration
 *
 * This file contains all configuration for the Property module including:
 * - API endpoints and versioning
 * - Field configurations for tables and forms
 * - Route and permission settings
 * - UI labels and titles
 *
 * Generated automatically - Modifications will be preserved if regenerated
 */

import app_config from "@config/app_config";
import setup_type from "@/shared/setup/setup_type";

const prefix: string = "Property";

const setup: setup_type = {
    // Module Identity
    prefix,
    module_name: "property",
    store_prefix: "property",
    route_prefix: "Property",
    route_path: "property",

    // Permission Configuration
    permission: ["admin", "super_admin"],
    permission_slugs: {
        view: "property-view",
        details: "property-details",
        create: "property-create",
        edit: "property-edit",
        delete: "property-delete",
        import: "property-import",
    },

    // API Configuration
    api_host: app_config.api_host,
    api_version: app_config.api_version,
    api_end_point: "properties",

    // Field Selection for API requests
    select_fields: [
        "id",
        "property_type_id",
            "project_id",
            "agent_id",
            "title",
            "purpose",
            "availability",
            "price",
            "price_note",
            "location",
            "address",
            "size_sqft",
            "land_size",
            "bedrooms",
            "bathrooms",
            "balconies",
            "floor_no",
            "parking",
            "facing",
            "cover_image",
            "gallery",
            "short_description",
            "description",
            "features",
            "video_link",
            "map",
            "is_featured",
        "status",
        "slug",
        "created_at",
        "deleted_at"
    ],

    // Available columns for sorting
    sort_by_cols: [
        "id",
        "title",
            "purpose",
            "availability",
            "price",
            "price_note",
            "location",
            "address",
            "size_sqft",
            "land_size",
            "bedrooms",
            "bathrooms",
            "balconies",
            "floor_no",
            "parking",
            "facing",
            "cover_image",
            "gallery",
            "short_description",
            "description",
            "features",
            "video_link",
            "map",
            "is_featured",
        "status",
        "created_at",
    ],

    // Table header columns (shown in list view)
    // FK fields use readable labels; regular fields use raw names
    table_header_data: [
        "id",
        "cover_image",
        "title",
        "Property Type",
        "purpose",
        "availability",
        "price",
        "location",
        "bedrooms",
        "size_sqft",
        "status",
        "created_at",
    ],

    // Table row data fields (rendered in list view)
    // FK fields use camelCase relation key so item[key] returns the eager-loaded object
    // TableBody auto-extracts .name from the object
    table_row_data: [
        "id",
        "cover_image",
        "title",
        "property_type_id",
        "purpose",
        "availability",
        "price",
        "location",
        "bedrooms",
        "size_sqft",
        "status",
        "created_at",
    ],

    // Quick view modal data fields
    quick_view_data: [
        "id",
        "property_type_id",
            "project_id",
            "agent_id",
            "title",
            "purpose",
            "availability",
            "price",
            "price_note",
            "location",
            "address",
            "size_sqft",
            "land_size",
            "bedrooms",
            "bathrooms",
            "balconies",
            "floor_no",
            "parking",
            "facing",
            "cover_image",
            "gallery",
            "short_description",
            "description",
            "features",
            "video_link",
            "map",
            "is_featured",
        "status",
        "created_at",
    ],

    // UI Labels and Titles
    layout_title: prefix + " Management",
    page_title: `${prefix} Management`,
    all_page_title: "All " + prefix,
    details_page_title: "Details " + prefix,
    create_page_title: "Create " + prefix,
    edit_page_title: "Edit " + prefix,
};

export default setup;
