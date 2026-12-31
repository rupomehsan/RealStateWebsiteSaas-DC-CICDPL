/** config/packages.php */
export const PACKAGES = { basic: "Basic", medium: "Medium", pro: "Professional" };

/** plans.limits: on/off features. Products, orders, users and storage are never limited. */
export const FEATURES = [
  { key: "custom_domain", label: "Own domain" },
  { key: "sms_notifications", label: "SMS notifications" },
];
