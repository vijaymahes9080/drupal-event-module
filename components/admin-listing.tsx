"use client";

import { useState } from "react";
import useSWR from "swr";
import { Button } from "@/components/ui/button";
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
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Badge } from "@/components/ui/badge";
import { Download } from "lucide-react";

const fetcher = (url: string) => fetch(url).then((r) => r.json());

interface EventConfig {
  id: string;
  eventDate: string;
  eventName: string;
  category: string;
}

interface Registration {
  id: string;
  fullName: string;
  email: string;
  collegeName: string;
  department: string;
  category: string;
  eventDate: string;
  eventName: string;
  createdAt: string;
}

export function AdminListing() {
  const [selectedDate, setSelectedDate] = useState("");
  const [selectedEvent, setSelectedEvent] = useState("");

  const { data: allEvents } = useSWR<EventConfig[]>("/api/events", fetcher, {
    refreshInterval: 3000,
  });

  // Build the registrations query
  const params = new URLSearchParams();
  if (selectedDate) params.set("eventDate", selectedDate);
  if (selectedEvent) params.set("eventName", selectedEvent);

  const { data: regData } = useSWR<{
    registrations: Registration[];
    total: number;
  }>(`/api/registrations?${params.toString()}`, fetcher, {
    refreshInterval: 3000,
  });

  const events = allEvents || [];
  const uniqueDates = [...new Set(events.map((e) => e.eventDate))].sort();
  const eventsForDate = events.filter((e) => e.eventDate === selectedDate);
  const uniqueEventNames = [...new Set(eventsForDate.map((e) => e.eventName))];

  const registrations = regData?.registrations || [];
  const total = regData?.total || 0;

  function handleExportCSV() {
    const csvParams = new URLSearchParams(params);
    csvParams.set("format", "csv");
    window.open(`/api/registrations?${csvParams.toString()}`, "_blank");
  }

  return (
    <Card>
      <CardHeader>
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <CardTitle>Registrations</CardTitle>
            <CardDescription>
              Filter and export event registrations.
            </CardDescription>
          </div>
          <Button
            variant="outline"
            onClick={handleExportCSV}
            disabled={registrations.length === 0}
            className="gap-2 bg-transparent"
          >
            <Download className="h-4 w-4" />
            Export CSV
          </Button>
        </div>
      </CardHeader>
      <CardContent>
        <div className="flex flex-col gap-4">
          {/* Filters */}
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="flex flex-col gap-1.5">
              <Label>Event Date</Label>
              <Select
                value={selectedDate}
                onValueChange={(v) => {
                  setSelectedDate(v);
                  setSelectedEvent("");
                }}
              >
                <SelectTrigger>
                  <SelectValue placeholder="All dates" />
                </SelectTrigger>
                <SelectContent>
                  {uniqueDates.map((d) => (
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
                value={selectedEvent}
                onValueChange={setSelectedEvent}
                disabled={!selectedDate}
              >
                <SelectTrigger>
                  <SelectValue
                    placeholder={
                      selectedDate ? "All events" : "Select a date first"
                    }
                  />
                </SelectTrigger>
                <SelectContent>
                  {uniqueEventNames.map((name) => (
                    <SelectItem key={name} value={name}>
                      {name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          </div>

          {/* Participant count */}
          <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">
              Total Participants:
            </span>
            <Badge variant="secondary" className="text-sm">
              {total}
            </Badge>
          </div>

          {/* Table */}
          {registrations.length === 0 ? (
            <div className="rounded-md border p-8 text-center text-muted-foreground">
              No registrations found for the selected filters.
            </div>
          ) : (
            <div className="rounded-md border">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Email</TableHead>
                    <TableHead>Event Date</TableHead>
                    <TableHead>College</TableHead>
                    <TableHead>Department</TableHead>
                    <TableHead>Submitted</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {registrations.map((r) => (
                    <TableRow key={r.id}>
                      <TableCell className="font-medium">
                        {r.fullName}
                      </TableCell>
                      <TableCell>{r.email}</TableCell>
                      <TableCell>{r.eventDate}</TableCell>
                      <TableCell>{r.collegeName}</TableCell>
                      <TableCell>{r.department}</TableCell>
                      <TableCell>
                        {new Date(r.createdAt).toLocaleDateString()}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          )}
        </div>
      </CardContent>
    </Card>
  );
}
