//app layout
import Layout from "../Layouts/Layout.vue";
//Dashboard (lazy-loaded: keeps Chart.js out of the initial bundle)
const Dashboard = () => import("../Management/Dashboard/Dashboard.vue");
//SettingsRoutes
import SettingsRoutes from "../Management/Settings/setup/routes.js";
//UserManagementRoutes
import UserRoutes from "../Management/UserManagement/User/setup/routes.js";
import UserRoleRoutes from "../Management/UserManagement/Role/setup/routes.js";
//SaaS (billing, domains)
import SaasRoutes from "../Management/Saas/routes.js";
//Shop modules
import ProductRoutes from "../Management/ProductManagement/Product/setup/routes.js";
import ProductCategoryRoutes from "../Management/ProductManagement/ProductCategory/setup/routes.js";
import AttributeRoutes from "../Management/ProductManagement/Attribute/setup/routes.js";
import OrderRoutes from "../Management/OrderManagement/Order/setup/routes.js";
import CustomerRoutes from "../Management/CustomerManagement/Customer/setup/routes.js";
import DeliveryAreaRoutes from "../Management/DeliveryManagement/DeliveryArea/setup/routes.js";
import ReviewRoutes from "../Management/ReviewManagement/Review/setup/routes.js";
import FAQRoutes from "../Management/FAQManagement/FAQ/setup/routes.js";
import HeroSectionRoutes from "../Management/CMSManagement/HeroSection/setup/routes.js";
import BenefitCardRoutes from "../Management/CMSManagement/BenefitCard/setup/routes.js";
import HowItWorksStepRoutes from "../Management/CMSManagement/HowItWorksStep/setup/routes.js";
import BannerRoutes from "../Management/CMSManagement/Banner/setup/routes.js";
import TestimonialRoutes from "../Management/CMSManagement/Testimonial/setup/routes.js";
import LandingPageRoutes from "../Management/CMSManagement/LandingPage/setup/routes.js";
//routes
import InquiryRoutes from '../Management/EstateManagement/Inquiry/setup/routes.js';
import PropertyRoutes from '../Management/EstateManagement/Property/setup/routes.js';
import ProjectRoutes from '../Management/EstateManagement/Project/setup/routes.js';
import AgentRoutes from '../Management/EstateManagement/Agent/setup/routes.js';
import PropertyTypeRoutes from '../Management/EstateManagement/PropertyType/setup/routes.js';
import OrderExchangeRoutes from '../Management/OrderManagement/OrderExchange/setup/routes.js';
import OrderRefundRoutes from '../Management/OrderManagement/OrderRefund/setup/routes.js';
import OrderReturnRoutes from '../Management/OrderManagement/OrderReturn/setup/routes.js';
import EmailTemplateRoutes from '../Management/MarketingManagement/EmailTemplate/setup/routes.js';
import SmsHistoryRoutes from '../Management/MarketingManagement/SmsHistory/setup/routes.js';
import SmsTemplateRoutes from '../Management/MarketingManagement/SmsTemplate/setup/routes.js';
import PushNotificationRoutes from '../Management/MarketingManagement/PushNotification/setup/routes.js';
import MlmWithdrawalRequestRoutes from '../Management/MlmManagement/MlmWithdrawalRequest/setup/routes.js';
import MlmWalletTransactionRoutes from '../Management/MlmManagement/MlmWalletTransaction/setup/routes.js';
import PassiveIncomeContentRoutes from '../Management/MlmManagement/PassiveIncomeContent/setup/routes.js';
import MlmCommissionRoutes from '../Management/MlmManagement/MlmCommission/setup/routes.js';
import CommissionRateRoutes from '../Management/MlmManagement/CommissionRate/setup/routes.js';
import MlmCommissionSettingRoutes from '../Management/MlmManagement/MlmCommissionSetting/setup/routes.js';
import PurchasePaymentRoutes from '../Management/AccountManagement/PurchasePayment/setup/routes.js';
import SupplierPaymentRoutes from '../Management/AccountManagement/SupplierPayment/setup/routes.js';
import CustomerPaymentRoutes from '../Management/AccountManagement/CustomerPayment/setup/routes.js';
import MoneyTransferRoutes from '../Management/AccountManagement/MoneyTransfer/setup/routes.js';
import MoneyDepositRoutes from '../Management/AccountManagement/MoneyDeposit/setup/routes.js';
import ExpenseRoutes from '../Management/AccountManagement/Expense/setup/routes.js';
import ExpenseCategoryRoutes from '../Management/AccountManagement/ExpenseCategory/setup/routes.js';
import TaxRoutes from '../Management/AccountManagement/Tax/setup/routes.js';
import PaymentTypeRoutes from '../Management/AccountManagement/PaymentType/setup/routes.js';
import PaymentVoucherRoutes from '../Management/AccountManagement/PaymentVoucher/setup/routes.js';
import AccountTransactionRoutes from '../Management/AccountManagement/AccountTransaction/setup/routes.js';
import AccountSubsidiaryLedgerRoutes from '../Management/AccountManagement/AccountSubsidiaryLedger/setup/routes.js';
import AccountGroupRoutes from '../Management/AccountManagement/AccountGroup/setup/routes.js';
import AccountTypeRoutes from '../Management/AccountManagement/AccountType/setup/routes.js';
import AccountsConfigurationRoutes from '../Management/AccountManagement/AccountsConfiguration/setup/routes.js';
import ProductStockRoutes from '../Management/InventoryManagement/ProductStock/setup/routes.js';
import ProductPurchaseOrderRoutes from '../Management/InventoryManagement/ProductPurchaseOrder/setup/routes.js';
import ProductPurchaseQuotationRoutes from '../Management/InventoryManagement/ProductPurchaseQuotation/setup/routes.js';
import ProductPurchaseOtherChargeRoutes from '../Management/InventoryManagement/ProductPurchaseOtherCharge/setup/routes.js';
import ProductSupplierRoutes from '../Management/InventoryManagement/ProductSupplier/setup/routes.js';
import SupplierSourceTypeRoutes from '../Management/InventoryManagement/SupplierSourceType/setup/routes.js';
import ProductWarehouseRoomCartonRoutes from '../Management/InventoryManagement/ProductWarehouseRoomCarton/setup/routes.js';
import ProductWarehouseRoomRoutes from '../Management/InventoryManagement/ProductWarehouseRoom/setup/routes.js';
import ProductWarehouseRoutes from '../Management/InventoryManagement/ProductWarehouse/setup/routes.js';
import ProductQuestionAnswerRoutes from '../Management/ProductManagement/ProductQuestionAnswer/setup/routes.js';
import ProductWarrantyRoutes from '../Management/ProductManagement/ProductWarranty/setup/routes.js';
import UnitRoutes from '../Management/ProductManagement/Unit/setup/routes.js';
import ProductModelRoutes from '../Management/ProductManagement/ProductModel/setup/routes.js';
import FlagRoutes from '../Management/ProductManagement/Flag/setup/routes.js';
import BrandRoutes from '../Management/ProductManagement/Brand/setup/routes.js';
import SocialLoginRoutes from '../Management/SettingManagement/SocialLogin/setup/routes.js';
import GoogleRecaptchaRoutes from '../Management/SettingManagement/GoogleRecaptcha/setup/routes.js';
import AboutPageRoutes from '../Management/WebsiteManagement/AboutPage/setup/routes.js';
import TermsAndPolicyRoutes from '../Management/WebsiteManagement/TermsAndPolicy/setup/routes.js';
import VideoGalleryRoutes from '../Management/WebsiteManagement/VideoGallery/setup/routes.js';
import CustomPageRoutes from '../Management/WebsiteManagement/CustomPage/setup/routes.js';
import SideBannerRoutes from '../Management/WebsiteManagement/SideBanner/setup/routes.js';
import PromotionalBannerRoutes from '../Management/WebsiteManagement/PromotionalBanner/setup/routes.js';
import OutletRoutes from '../Management/WebsiteManagement/Outlet/setup/routes.js';
import SupportTicketRoutes from '../Management/CrmManagement/SupportTicket/setup/routes.js';
import SubscribedUserRoutes from '../Management/CrmManagement/SubscribedUser/setup/routes.js';
import ContactRequestRoutes from '../Management/CrmManagement/ContactRequest/setup/routes.js';
import CustomerNextContactDateRoutes from '../Management/CrmManagement/CustomerNextContactDate/setup/routes.js';
import CustomerContactHistoryRoutes from '../Management/CrmManagement/CustomerContactHistory/setup/routes.js';
import CustomerSourceTypeRoutes from '../Management/CrmManagement/CustomerSourceType/setup/routes.js';
import CustomerCategoryRoutes from '../Management/CrmManagement/CustomerCategory/setup/routes.js';
import ConfigSetupRoutes from '../Management/ConfigurationManagement/ConfigSetup/setup/routes.js';
import PaymentGatewayRoutes from '../Management/ConfigurationManagement/PaymentGateway/setup/routes.js';
import SmsGatewayRoutes from '../Management/ConfigurationManagement/SmsGateway/setup/routes.js';
import EmailConfigureRoutes from '../Management/ConfigurationManagement/EmailConfigure/setup/routes.js';
import UnionRoutes from '../Management/ConfigurationManagement/Union/setup/routes.js';
import UpazilaRoutes from '../Management/ConfigurationManagement/Upazila/setup/routes.js';
import DistrictRoutes from '../Management/ConfigurationManagement/District/setup/routes.js';
import DivisionRoutes from '../Management/ConfigurationManagement/Division/setup/routes.js';
import CountryRoutes from '../Management/ConfigurationManagement/Country/setup/routes.js';
import DeviceConditionRoutes from '../Management/ConfigurationManagement/DeviceCondition/setup/routes.js';
import StorageTypeRoutes from '../Management/ConfigurationManagement/StorageType/setup/routes.js';
import SimRoutes from '../Management/ConfigurationManagement/Sim/setup/routes.js';
import BlogRoutes from '../Management/BlogManagement/Blog/setup/routes.js';
import BlogWriterRoutes from '../Management/BlogManagement/BlogWriter/setup/routes.js';
import BlogTagRoutes from '../Management/BlogManagement/BlogTag/setup/routes.js';
import BlogCategoryRoutes from '../Management/BlogManagement/BlogCategory/setup/routes.js';

// one component behind several menus: a copy per route, so going from one to the other opens the page anew
const own = (load) => () => load().then((m) => ({ ...m.default }));



const routes = {
  path: "",
  component: Layout,
  children: [
    {
      path: "dashboard",
      component: Dashboard,
      name: "adminDashboard",
    },
    { path: "profit-calculator", component: () => import("../Management/AccountManagement/ProfitPlan/ProfitPlan.vue"), name: "ProfitPlan", meta: { permission: "expense-view" } },
    { path: "accounts", component: () => import("../Management/AccountManagement/Books/Accounts.vue"), name: "BooksHome", meta: { permission: "account-transaction-view" } },
    { path: "accounts/expenses", component: own(() => import("../Management/AccountManagement/Books/Vouchers.vue")), name: "BooksExpense", meta: { permission: "expense-view" }, props: { type: "expense" } },
    { path: "accounts/payments", component: own(() => import("../Management/AccountManagement/Books/Vouchers.vue")), name: "BooksPayment", meta: { permission: "account-transaction-view" }, props: { type: "payment" } },
    { path: "accounts/receipts", component: own(() => import("../Management/AccountManagement/Books/Vouchers.vue")), name: "BooksReceipt", meta: { permission: "account-transaction-view" }, props: { type: "receipt" } },
    { path: "accounts/transfers", component: own(() => import("../Management/AccountManagement/Books/Vouchers.vue")), name: "BooksTransfer", meta: { permission: "account-transaction-view" }, props: { type: "transfer" } },
    { path: "accounts/journal-voucher", component: () => import("../Management/AccountManagement/Books/JournalVoucher.vue"), name: "BooksJournalVoucher", meta: { permission: "accounts-configuration-edit" } },
    { path: "accounts/customer-due", component: own(() => import("../Management/AccountManagement/Books/Dues.vue")), name: "BooksReceivable", meta: { permission: "account-transaction-view" }, props: { side: "customer" } },
    { path: "accounts/supplier-due", component: own(() => import("../Management/AccountManagement/Books/Dues.vue")), name: "BooksPayable", meta: { permission: "account-transaction-view" }, props: { side: "supplier" } },
    { path: "accounts/courier-payments", component: () => import("../Management/AccountManagement/Books/Courier.vue"), name: "BooksCourier", meta: { permission: "account-transaction-view" } },
    { path: "accounts/cash-book", component: own(() => import("../Management/AccountManagement/Books/Ledger.vue")), name: "BooksCashBook", meta: { permission: "account-transaction-view" }, props: { book: "cash" } },
    { path: "accounts/bank-book", component: own(() => import("../Management/AccountManagement/Books/Ledger.vue")), name: "BooksBankBook", meta: { permission: "account-transaction-view" }, props: { book: "bank" } },
    { path: "accounts/ledger", component: own(() => import("../Management/AccountManagement/Books/Ledger.vue")), name: "BooksLedger", meta: { permission: "account-transaction-view" }, props: { book: "ledger" } },
    { path: "accounts/journal", component: () => import("../Management/AccountManagement/Books/Journal.vue"), name: "BooksJournal", meta: { permission: "account-transaction-view" } },
    { path: "accounts/profit-and-loss", component: own(() => import("../Management/AccountManagement/Books/Reports.vue")), name: "BooksProfit", meta: { permission: "account-transaction-view" }, props: { report: "profit" } },
    { path: "accounts/balance-sheet", component: own(() => import("../Management/AccountManagement/Books/Reports.vue")), name: "BooksBalance", meta: { permission: "account-transaction-view" }, props: { report: "balance" } },
    { path: "accounts/trial-balance", component: own(() => import("../Management/AccountManagement/Books/Reports.vue")), name: "BooksTrial", meta: { permission: "account-transaction-view" }, props: { report: "trial" } },
    { path: "accounts/cash-flow", component: own(() => import("../Management/AccountManagement/Books/Reports.vue")), name: "BooksCashFlow", meta: { permission: "account-transaction-view" }, props: { report: "cashflow" } },
    { path: "accounts/expense-report", component: own(() => import("../Management/AccountManagement/Books/Reports.vue")), name: "BooksExpenseReport", meta: { permission: "account-transaction-view" }, props: { report: "expense" } },
    { path: "accounts/chart-of-accounts", component: () => import("../Management/AccountManagement/Books/ChartOfAccounts.vue"), name: "BooksChart", meta: { permission: "account-transaction-view" } },
    { path: "accounts/opening-balance", component: () => import("../Management/AccountManagement/Books/OpeningPage.vue"), name: "BooksOpening", meta: { permission: "accounts-configuration-edit" } },
    { path: "accounts/monthly-expenses", component: () => import("../Management/AccountManagement/Books/Monthly.vue"), name: "BooksMonthly", meta: { permission: "expense-view" } },
    { path: "marketing/promo-codes", component: () => import("../Management/MarketingManagement/Marketing/Promos.vue"), name: "MarketingPromos", meta: { permission: "promo-code-view" } },
    { path: "marketing/unfinished-orders", component: () => import("../Management/MarketingManagement/Marketing/Unfinished.vue"), name: "MarketingUnfinished", meta: { permission: "customer-view" } },
    { path: "marketing/ad-report", component: () => import("../Management/MarketingManagement/Marketing/AdReport.vue"), name: "MarketingReport", meta: { permission: "settings-edit" } },
    { path: "crm/customers", component: () => import("../Management/CrmManagement/Crm/Customers.vue"), name: "CrmCustomers", meta: { permission: "customer-view" } },
    { path: "crm/customers/:id", component: () => import("../Management/CrmManagement/Crm/CustomerPage.vue"), name: "CrmCustomer", meta: { permission: "customer-details" } },
    { path: "crm/groups", component: () => import("../Management/CrmManagement/Crm/Groups.vue"), name: "CrmGroups", meta: { permission: "customer-category-view" } },
    { path: "crm/follow-ups", component: () => import("../Management/CrmManagement/Crm/FollowUps.vue"), name: "CrmFollowUps", meta: { permission: "customer-next-contact-date-view" } },
    { path: "crm/settings", component: () => import("../Management/CrmManagement/Crm/CrmSettings.vue"), name: "CrmSettings", meta: { permission: "customer-edit" } },
    { path: "crm/messages", component: () => import("../Management/CrmManagement/Crm/Messages.vue"), name: "CrmMessages", meta: { permission: "contact-request-view" } },
    { path: "returns", component: () => import("../Management/OrderManagement/SaleReturn/Returns.vue"), name: "SaleReturns", meta: { permission: "order-return-view" } },
    { path: "pos", component: () => import("../Management/Pos/Index.vue"), name: "Pos", meta: { permission: "pos-view" } },
    //shop modules
    ProductRoutes,
    ProductCategoryRoutes,
    AttributeRoutes,
    OrderRoutes,
    CustomerRoutes,
    DeliveryAreaRoutes,
    { path: "promo-code/:rest(.*)*", redirect: { name: "MarketingPromos" } },          // the old form pages
    ReviewRoutes,
    FAQRoutes,
    HeroSectionRoutes,
    BenefitCardRoutes,
    HowItWorksStepRoutes,
    BannerRoutes,
    TestimonialRoutes,
    LandingPageRoutes,
    //management routes
        InquiryRoutes,
        PropertyRoutes,
        ProjectRoutes,
        AgentRoutes,
        PropertyTypeRoutes,
        OrderExchangeRoutes,
        OrderRefundRoutes,
        OrderReturnRoutes,
        EmailTemplateRoutes,
        SmsHistoryRoutes,
        SmsTemplateRoutes,
        PushNotificationRoutes,
        MlmWithdrawalRequestRoutes,
        MlmWalletTransactionRoutes,
        PassiveIncomeContentRoutes,
        MlmCommissionRoutes,
        CommissionRateRoutes,
        MlmCommissionSettingRoutes,
        PurchasePaymentRoutes,
        SupplierPaymentRoutes,
        CustomerPaymentRoutes,
        MoneyTransferRoutes,
        MoneyDepositRoutes,
        ExpenseRoutes,
        ExpenseCategoryRoutes,
        TaxRoutes,
        PaymentTypeRoutes,
        PaymentVoucherRoutes,
        AccountTransactionRoutes,
        AccountSubsidiaryLedgerRoutes,
        AccountGroupRoutes,
        AccountTypeRoutes,
        AccountsConfigurationRoutes,
        ProductStockRoutes,
        ProductPurchaseOrderRoutes,
        ProductPurchaseQuotationRoutes,
        ProductPurchaseOtherChargeRoutes,
        ProductSupplierRoutes,
        SupplierSourceTypeRoutes,
        ProductWarehouseRoomCartonRoutes,
        ProductWarehouseRoomRoutes,
        ProductWarehouseRoutes,
        ProductQuestionAnswerRoutes,
        ProductWarrantyRoutes,
        UnitRoutes,
        ProductModelRoutes,
        FlagRoutes,
        BrandRoutes,
        SocialLoginRoutes,
        GoogleRecaptchaRoutes,
        AboutPageRoutes,
        TermsAndPolicyRoutes,
        VideoGalleryRoutes,
        CustomPageRoutes,
        SideBannerRoutes,
        PromotionalBannerRoutes,
        OutletRoutes,
        SupportTicketRoutes,
        SubscribedUserRoutes,
        ContactRequestRoutes,
        CustomerNextContactDateRoutes,
        CustomerContactHistoryRoutes,
        CustomerSourceTypeRoutes,
        CustomerCategoryRoutes,
        ConfigSetupRoutes,
        PaymentGatewayRoutes,
        SmsGatewayRoutes,
        EmailConfigureRoutes,
        UnionRoutes,
        UpazilaRoutes,
        DistrictRoutes,
        DivisionRoutes,
        CountryRoutes,
        DeviceConditionRoutes,
        StorageTypeRoutes,
        SimRoutes,
        BlogRoutes,
        BlogWriterRoutes,
        BlogTagRoutes,
        BlogCategoryRoutes,


   

    //user routes
    UserRoutes,
    UserRoleRoutes,
    //settings
    SettingsRoutes,
    //SaaS
    ...SaasRoutes,
  ],
};

export default routes;
