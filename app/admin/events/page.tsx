"use client";

import { EventConfigForm } from "@/components/event-config-form";
import { EventsList } from "@/components/events-list";
import { useSWRConfig } from "swr";

export default function EventsPage() {
  const { mutate } = useSWRConfig();

  return (
    <div className="flex flex-col gap-6">
      <EventConfigForm onCreated={() => mutate("/api/events")} />
      <EventsList />
    </div>
  );
}
