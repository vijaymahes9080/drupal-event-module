import { NextResponse } from "next/server";
import { getSettings, updateSettings } from "@/lib/store";

export async function GET() {
  return NextResponse.json(getSettings());
}

export async function PUT(request: Request) {
  const body = await request.json();
  const { adminEmail, enableAdminNotifications } = body;

  if (!adminEmail) {
    return NextResponse.json({ error: "Admin email is required." }, { status: 400 });
  }

  updateSettings({ adminEmail, enableAdminNotifications: !!enableAdminNotifications });
  return NextResponse.json({ message: "Settings updated.", settings: getSettings() });
}
