import { NextResponse } from "next/server";
import {
  getRegistrations,
  addRegistration,
  getEventConfigs,
  type Registration,
} from "@/lib/store";
import { hasSpecialCharacters, isValidEmail } from "@/lib/validation";

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const eventDate = searchParams.get("eventDate");
  const eventName = searchParams.get("eventName");
  const format = searchParams.get("format");

  let regs = getRegistrations();

  if (eventDate) {
    regs = regs.filter((r) => r.eventDate === eventDate);
  }
  if (eventName) {
    regs = regs.filter((r) => r.eventName === eventName);
  }

  if (format === "csv") {
    const header = "Name,Email,Event Date,Event Name,Category,College,Department,Submitted";
    const rows = regs.map(
      (r) =>
        `"${r.fullName}","${r.email}","${r.eventDate}","${r.eventName}","${r.category}","${r.collegeName}","${r.department}","${r.createdAt}"`
    );
    const csv = [header, ...rows].join("\n");
    return new Response(csv, {
      headers: {
        "Content-Type": "text/csv",
        "Content-Disposition": "attachment; filename=registrations.csv",
      },
    });
  }

  return NextResponse.json({ registrations: regs, total: regs.length });
}

export async function POST(request: Request) {
  const body = await request.json();
  const { fullName, email, collegeName, department, category, eventDate, eventName } = body;

  // Validate required fields
  if (!fullName || !email || !collegeName || !department || !category || !eventDate || !eventName) {
    return NextResponse.json({ error: "All fields are required." }, { status: 400 });
  }

  // Validate email format
  if (!isValidEmail(email)) {
    return NextResponse.json({ error: "Invalid email format." }, { status: 400 });
  }

  // Validate special characters
  for (const [field, value] of Object.entries({ fullName, collegeName, department })) {
    if (hasSpecialCharacters(value as string)) {
      return NextResponse.json(
        { error: `Special characters are not allowed in ${field === "fullName" ? "Full Name" : field === "collegeName" ? "College Name" : "Department"}.` },
        { status: 400 }
      );
    }
  }

  // Check duplicate: email + eventDate
  const existing = getRegistrations().find(
    (r) => r.email === email && r.eventDate === eventDate
  );
  if (existing) {
    return NextResponse.json(
      { error: "You have already registered for an event on this date." },
      { status: 409 }
    );
  }

  // Find matching event config
  const config = getEventConfigs().find(
    (c) => c.category === category && c.eventDate === eventDate && c.eventName === eventName
  );
  if (!config) {
    return NextResponse.json({ error: "Event not found." }, { status: 404 });
  }

  // Check registration window
  const now = new Date().toISOString().split("T")[0];
  if (now < config.registrationStartDate || now > config.registrationEndDate) {
    return NextResponse.json(
      { error: "Registration is not currently open for this event." },
      { status: 400 }
    );
  }

  const registration: Registration = {
    id: crypto.randomUUID(),
    fullName,
    email,
    collegeName,
    department,
    category,
    eventDate,
    eventName,
    eventConfigId: config.id,
    createdAt: new Date().toISOString(),
  };

  addRegistration(registration);

  return NextResponse.json(
    { message: "Registration successful! A confirmation email has been sent.", registration },
    { status: 201 }
  );
}
