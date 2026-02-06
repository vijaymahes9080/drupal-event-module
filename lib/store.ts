// ── Types ──────────────────────────────────────────────────────────
export interface EventConfig {
  id: string;
  registrationStartDate: string;
  registrationEndDate: string;
  eventDate: string;
  eventName: string;
  category: string;
}

export interface Registration {
  id: string;
  fullName: string;
  email: string;
  collegeName: string;
  department: string;
  category: string;
  eventDate: string;
  eventName: string;
  eventConfigId: string;
  createdAt: string;
}

export interface Settings {
  adminEmail: string;
  enableAdminNotifications: boolean;
}

// ── In-memory store (server-side, persists across requests in dev) ──
const globalStore = globalThis as unknown as {
  __eventConfigs?: EventConfig[];
  __registrations?: Registration[];
  __settings?: Settings;
};

export function getEventConfigs(): EventConfig[] {
  if (!globalStore.__eventConfigs) {
    globalStore.__eventConfigs = [];
  }
  return globalStore.__eventConfigs;
}

export function addEventConfig(config: EventConfig) {
  getEventConfigs().push(config);
}

export function getRegistrations(): Registration[] {
  if (!globalStore.__registrations) {
    globalStore.__registrations = [];
  }
  return globalStore.__registrations;
}

export function addRegistration(reg: Registration) {
  getRegistrations().push(reg);
}

export function getSettings(): Settings {
  if (!globalStore.__settings) {
    globalStore.__settings = {
      adminEmail: "admin@example.com",
      enableAdminNotifications: true,
    };
  }
  return globalStore.__settings;
}

export function updateSettings(s: Settings) {
  globalStore.__settings = s;
}
