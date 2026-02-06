"use client";

import React from "react"

import { useState, useEffect } from "react";
import useSWR from "swr";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { toast } from "sonner";

const fetcher = (url: string) => fetch(url).then((r) => r.json());

interface EventConfig {
  id: string;
  registrationStartDate: string;
  registrationEndDate: string;
  eventDate: string;
  eventName: string;
  category: string;
}

export function RegistrationForm() {
  const [loading, setLoading] = useState(false);
  const [form, setForm] = useState({
    fullName: "",
    email: "",
    collegeName: "",
    department: "",
    category: "",
    eventDate: "",
    eventName: "",
  });

  // Fetch all event configs
  const { data: allEvents } = useSWR<EventConfig[]>("/api/events", fetcher, {
    refreshInterval: 5000,
  });

  // Filter to only events with open registration windows
  const now = new Date().toISOString().split("T")[0];
  const openEvents = (allEvents || []).filter(
    (e) => now >= e.registrationStartDate && now <= e.registrationEndDate
  );

  // Unique categories from open events
  const categories = [...new Set(openEvents.map((e) => e.category))];

  // Dates for selected category
  const datesForCategory = [
    ...new Set(
      openEvents
        .filter((e) => e.category === form.category)
        .map((e) => e.eventDate)
    ),
  ];

  // Event names for selected category + date
  const eventsForCategoryAndDate = openEvents.filter(
    (e) => e.category === form.category && e.eventDate === form.eventDate
  );

  // Reset dependent fields when parent changes
  useEffect(() => {
    setForm((p) => ({ ...p, eventDate: "", eventName: "" }));
  }, [form.category]);

  useEffect(() => {
    setForm((p) => ({ ...p, eventName: "" }));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [form.eventDate]);

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setLoading(true);
    try {
      const res = await fetch("/api/registrations", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(form),
      });
      const data = await res.json();
      if (!res.ok) {
        toast.error(data.error);
        return;
      }
      toast.success(data.message);
      setForm({
        fullName: "",
        email: "",
        collegeName: "",
        department: "",
        category: "",
        eventDate: "",
        eventName: "",
      });
    } catch {
      toast.error("Something went wrong.");
    } finally {
      setLoading(false);
    }
  }

  if (!allEvents) {
    return (
      <Card>
        <CardContent className="p-12 text-center text-muted-foreground">
          Loading events...
        </CardContent>
      </Card>
    );
  }

  if (openEvents.length === 0) {
    return (
      <Card>
        <CardHeader>
          <CardTitle>Event Registration</CardTitle>
        </CardHeader>
        <CardContent>
          <p className="text-muted-foreground">
            No events are currently open for registration. Please check back
            later.
          </p>
        </CardContent>
      </Card>
    );
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>Event Registration</CardTitle>
        <CardDescription>
          Fill in your details below to register for an upcoming event.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form onSubmit={handleSubmit} className="flex flex-col gap-4">
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="fullName">Full Name</Label>
              <Input
                id="fullName"
                required
                placeholder="John Doe"
                value={form.fullName}
                onChange={(e) =>
                  setForm((p) => ({ ...p, fullName: e.target.value }))
                }
              />
            </div>
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="email">Email Address</Label>
              <Input
                id="email"
                type="email"
                required
                placeholder="john@example.com"
                value={form.email}
                onChange={(e) =>
                  setForm((p) => ({ ...p, email: e.target.value }))
                }
              />
            </div>
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="collegeName">College Name</Label>
              <Input
                id="collegeName"
                required
                placeholder="MIT"
                value={form.collegeName}
                onChange={(e) =>
                  setForm((p) => ({ ...p, collegeName: e.target.value }))
                }
              />
            </div>
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="department">Department</Label>
              <Input
                id="department"
                required
                placeholder="Computer Science"
                value={form.department}
                onChange={(e) =>
                  setForm((p) => ({ ...p, department: e.target.value }))
                }
              />
            </div>
          </div>

          {/* Cascading selects: Category -> Date -> Event Name */}
          <div className="flex flex-col gap-1.5">
            <Label>Category</Label>
            <Select
              value={form.category}
              onValueChange={(v) =>
                setForm((p) => ({
                  ...p,
                  category: v,
                  eventDate: "",
                  eventName: "",
                }))
              }
            >
              <SelectTrigger>
                <SelectValue placeholder="Select a category" />
              </SelectTrigger>
              <SelectContent>
                {categories.map((c) => (
                  <SelectItem key={c} value={c}>
                    {c}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          <div className="flex flex-col gap-1.5">
            <Label>Event Date</Label>
            <Select
              value={form.eventDate}
              onValueChange={(v) =>
                setForm((p) => ({ ...p, eventDate: v, eventName: "" }))
              }
              disabled={!form.category}
            >
              <SelectTrigger>
                <SelectValue
                  placeholder={
                    form.category
                      ? "Select an event date"
                      : "Select a category first"
                  }
                />
              </SelectTrigger>
              <SelectContent>
                {datesForCategory.map((d) => (
                  <SelectItem key={d} value={d}>
                    {d}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          <div className="flex flex-col gap-1.5">
            <Label>Event Name</Label>
            <Select
              value={form.eventName}
              onValueChange={(v) =>
                setForm((p) => ({ ...p, eventName: v }))
              }
              disabled={!form.eventDate}
            >
              <SelectTrigger>
                <SelectValue
                  placeholder={
                    form.eventDate
                      ? "Select an event"
                      : "Select a date first"
                  }
                />
              </SelectTrigger>
              <SelectContent>
                {eventsForCategoryAndDate.map((ev) => (
                  <SelectItem key={ev.id} value={ev.eventName}>
                    {ev.eventName}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>

          <Button type="submit" disabled={loading || !form.eventName} className="mt-2">
            {loading ? "Submitting..." : "Register"}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}
