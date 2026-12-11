package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.button.MaterialButton;
import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.AppointmentDto;

import java.util.List;

public class AppointmentAdapter extends RecyclerView.Adapter<AppointmentAdapter.VH> {
    public interface OnApptAction {
        void onAction(AppointmentDto appt, String action);
    }

    private final List<AppointmentDto> items;
    private final boolean isDoctorView;
    private final OnApptAction listener;

    public AppointmentAdapter(List<AppointmentDto> items, boolean isDoctorView, OnApptAction listener) {
        this.items = items;
        this.isDoctorView = isDoctorView;
        this.listener = listener;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_appointment, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        AppointmentDto a = items.get(position);
        holder.title.setText(isDoctorView
                ? (a.patientName != null ? a.patientName : "Patient #" + a.patientId)
                : (a.doctorName != null ? a.doctorName : "Doctor #" + a.doctorId));
        holder.status.setText(a.status);
        String time = a.startTime != null && a.startTime.length() >= 5 ? a.startTime.substring(0, 5) : "";
        holder.meta.setText(a.appointmentDate + " at " + time + " • " + (a.reason != null ? a.reason : ""));

        if (isDoctorView) {
            if ("Pending".equalsIgnoreCase(a.status)) {
                holder.actions.setVisibility(View.VISIBLE);
                holder.btnPrimary.setVisibility(View.VISIBLE);
                holder.btnSecondary.setVisibility(View.VISIBLE);
                holder.btnPrimary.setText("Approve");
                holder.btnSecondary.setText("Reject");
                holder.btnPrimary.setOnClickListener(v -> listener.onAction(a, "Approved"));
                holder.btnSecondary.setOnClickListener(v -> listener.onAction(a, "Rejected"));
            } else if ("Approved".equalsIgnoreCase(a.status)) {
                holder.actions.setVisibility(View.VISIBLE);
                holder.btnPrimary.setVisibility(View.VISIBLE);
                holder.btnSecondary.setVisibility(View.GONE);
                holder.btnPrimary.setText("Mark Completed");
                holder.btnPrimary.setOnClickListener(v -> listener.onAction(a, "Completed"));
            } else {
                holder.actions.setVisibility(View.GONE);
            }
        } else {
            if ("Pending".equalsIgnoreCase(a.status) || "Approved".equalsIgnoreCase(a.status)) {
                holder.actions.setVisibility(View.VISIBLE);
                holder.btnPrimary.setVisibility(View.GONE);
                holder.btnSecondary.setVisibility(View.VISIBLE);
                holder.btnSecondary.setText("Cancel Appointment");
                holder.btnSecondary.setOnClickListener(v -> listener.onAction(a, "Cancelled"));
            } else {
                holder.actions.setVisibility(View.GONE);
            }
        }
    }

    @Override
    public int getItemCount() {
        return items != null ? items.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final TextView title, status, meta;
        final LinearLayout actions;
        final MaterialButton btnPrimary, btnSecondary;

        VH(@NonNull View itemView) {
            super(itemView);
            title = itemView.findViewById(R.id.tvApptTitle);
            status = itemView.findViewById(R.id.tvApptStatus);
            meta = itemView.findViewById(R.id.tvApptMeta);
            actions = itemView.findViewById(R.id.llApptActions);
            btnPrimary = itemView.findViewById(R.id.btnApptPrimary);
            btnSecondary = itemView.findViewById(R.id.btnApptSecondary);
        }
    }
}
