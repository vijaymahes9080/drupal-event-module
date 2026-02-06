import { NextResponse } from "next/server";
import { getEventConfigs, addEventConfig, type EventConfig } from "@/lib/store";

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const category = searchParams.get("category");
  const eventDate = searchParams.get("eventDate");

  let configs = getEventConfigs();

  if (category) {
    configs = configs.filter((c) => c.category === category);
  }
  if (eventDate) {
    configs = configs.filter((c) => c.eventDate === eventDate);
  }

  return NextResponse.json(configs);
}

export async function POST(request: Request) {
  const body = await request.json();
  const { registrationStartDate, registrationEndDate, eventDate, eventName, category } = body;

  if (!registrationStartDate || !registrationEndDate || !eventDate || !eventName || !category) {
    return NextResponse.json({ error: "All fields are required." }, { status: 400 });
  }

  const config: EventConfig = {
    id: crypto.randomUUID(),
    registrationStartDate,
    registrationEndDate,
    eventDate,
    eventName,
    category,
  };

  addEventConfig(config);
  return NextResponse.json(config, { status: 201 });
}
