"""
ROOTIFY - Baseline / Load Testing Script
- 1000 concurrent virtual users
- Running continuously for 60 seconds (1 minute)
- Measures RPS, Total Requests, Errors, Min/Avg/Max/P95 response times
- Generates Excel report: load-tests/reports/load_test_results.xlsx
"""

import os
import statistics
import threading
import time
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timezone

import openpyxl
from openpyxl.styles import Font, PatternFill
import requests

BASE_URL = os.environ.get("ROOTIFY_API_URL", "http://localhost/ROOTIFY/BACKEND/api")
VIRTUAL_USERS = int(os.environ.get("LOAD_VUS", "1000"))
DURATION_SECONDS = int(os.environ.get("LOAD_DURATION_SEC", "60"))
REPORT_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), "reports")
REPORT_FILE = os.path.join(REPORT_DIR, "load_test_results.xlsx")

ENDPOINTS = [
    "health.php",
    "appointments/get_doctors.php",
    "appointments/get_available_slots.php?doctor_id=3",
    "patient/submit_assessment.php",
]


def main():
    os.makedirs(REPORT_DIR, exist_ok=True)
    stop_at = time.perf_counter() + DURATION_SECONDS
    lock = threading.Lock()
    latencies_ms = []
    endpoint_stats = {ep: {"count": 0, "errors": 0, "lat": []} for ep in ENDPOINTS}

    def worker(vu_id):
        sess = requests.Session()
        idx = vu_id % len(ENDPOINTS)
        while time.perf_counter() < stop_at:
            ep = ENDPOINTS[idx]
            idx = (idx + 1) % len(ENDPOINTS)
            t0 = time.perf_counter()
            ok = False
            try:
                r = sess.get(f"{BASE_URL}/{ep}", timeout=10)
                ok = r.status_code == 200
            except Exception:
                ok = False
            dt_ms = (time.perf_counter() - t0) * 1000.0
            with lock:
                latencies_ms.append(dt_ms)
                endpoint_stats[ep]["count"] += 1
                endpoint_stats[ep]["lat"].append(dt_ms)
                if not ok:
                    endpoint_stats[ep]["errors"] += 1

    print(f"Starting baseline load test: {VIRTUAL_USERS} VUs for {DURATION_SECONDS}s against {BASE_URL}...")
    wall_start = time.perf_counter()
    with ThreadPoolExecutor(max_workers=VIRTUAL_USERS) as pool:
        for vu in range(VIRTUAL_USERS):
            pool.submit(worker, vu)
    elapsed = time.perf_counter() - wall_start

    total_reqs = len(latencies_ms)
    total_errs = sum(v["errors"] for v in endpoint_stats.values())
    rps = total_reqs / max(elapsed, 0.001)
    lat_sorted = sorted(latencies_ms) if latencies_ms else [0.0]
    avg_ms = statistics.mean(lat_sorted)
    min_ms = lat_sorted[0]
    max_ms = lat_sorted[-1]
    p95_ms = lat_sorted[int(0.95 * (len(lat_sorted) - 1))]

    # Save Excel report
    wb = openpyxl.Workbook()
    ws_sum = wb.active
    ws_sum.title = "Load Test Summary"
    header_fill = PatternFill(start_color="1B4D3E", end_color="1B4D3E", fill_type="solid")
    header_font = Font(color="FFFFFF", bold=True)

    rows = [
        ("ROOTIFY - Baseline Load Test Summary", ""),
        ("Executed At (UTC)", datetime.now(timezone.utc).isoformat()),
        ("Target API Base", BASE_URL),
        ("Virtual Users (Concurrency)", VIRTUAL_USERS),
        ("Test Duration (seconds)", round(elapsed, 2)),
        ("Total Requests Sent", total_reqs),
        ("Failed Requests", total_errs),
        ("Requests Per Second (RPS)", round(rps, 2)),
        ("Min Response Time (ms)", round(min_ms, 2)),
        ("Average Response Time (ms)", round(avg_ms, 2)),
        ("P95 Response Time (ms)", round(p95_ms, 2)),
        ("Max Response Time (ms)", round(max_ms, 2)),
    ]
    for r in rows:
        ws_sum.append(list(r))
    ws_sum["A1"].font = Font(bold=True, size=13, color="1B4D3E")
    ws_sum.column_dimensions["A"].width = 30
    ws_sum.column_dimensions["B"].width = 45

    ws_ep = wb.create_sheet("Endpoint Breakdown")
    ep_headers = ["Endpoint", "Total Requests", "Errors", "Error Rate %", "Min (ms)", "Avg (ms)", "P95 (ms)", "Max (ms)"]
    ws_ep.append(ep_headers)
    for c in range(1, len(ep_headers) + 1):
        cell = ws_ep.cell(row=1, column=c)
        cell.fill = header_fill
        cell.font = header_font

    for ep, st in endpoint_stats.items():
        lats = sorted(st["lat"]) if st["lat"] else [0.0]
        cnt = st["count"]
        err_pct = (st["errors"] / max(cnt, 1)) * 100.0
        ws_ep.append([
            ep, cnt, st["errors"], round(err_pct, 2),
            round(lats[0], 2),
            round(statistics.mean(lats), 2),
            round(lats[int(0.95 * (len(lats) - 1))], 2),
            round(lats[-1], 2),
        ])
    for i, w in enumerate([44, 16, 10, 14, 12, 12, 12, 12], 1):
        ws_ep.column_dimensions[openpyxl.utils.get_column_letter(i)].width = w

    wb.save(REPORT_FILE)
    print(
        f"Load Test Complete: {total_reqs} reqs in {elapsed:.1f}s | RPS={rps:.2f} | "
        f"Avg={avg_ms:.1f}ms Min={min_ms:.1f}ms Max={max_ms:.1f}ms | Errors={total_errs} -> {REPORT_FILE}"
    )


if __name__ == "__main__":
    main()
