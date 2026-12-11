package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.button.MaterialButton;
import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.SlotDto;

import java.util.List;

public class SlotAdapter extends RecyclerView.Adapter<SlotAdapter.VH> {
    public interface OnSlotAction {
        void onAction(SlotDto slot);
    }

    private final List<SlotDto> slots;
    private final String actionLabel;
    private final boolean doctorMode;
    private final OnSlotAction listener;

    public SlotAdapter(List<SlotDto> slots, String actionLabel, boolean doctorMode, OnSlotAction listener) {
        this.slots = slots;
        this.actionLabel = actionLabel;
        this.doctorMode = doctorMode;
        this.listener = listener;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_slot, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        SlotDto s = slots.get(position);
        String start = s.startTime != null && s.startTime.length() >= 5 ? s.startTime.substring(0, 5) : s.startTime;
        String end = s.endTime != null && s.endTime.length() >= 5 ? s.endTime.substring(0, 5) : s.endTime;
        holder.dateTime.setText(s.slotDate + " • " + start + " - " + end);

        if (doctorMode) {
            if (s.isBooked == 1) {
                holder.sub.setText("Booked by " + (s.patientName != null ? s.patientName : "Patient")
                        + " (" + (s.appointmentStatus != null ? s.appointmentStatus : "Active") + ")");
                holder.btn.setVisibility(View.GONE);
            } else {
                holder.sub.setText(s.slotNotes != null && !s.slotNotes.isEmpty() ? s.slotNotes : "Open slot");
                holder.btn.setVisibility(View.VISIBLE);
                holder.btn.setText(actionLabel);
                holder.btn.setOnClickListener(v -> listener.onAction(s));
            }
        } else {
            holder.sub.setText((s.doctorName != null ? s.doctorName + " • " : "")
                    + (s.slotNotes != null ? s.slotNotes : "Available"));
            holder.btn.setVisibility(View.VISIBLE);
            holder.btn.setText(actionLabel);
            holder.btn.setOnClickListener(v -> listener.onAction(s));
        }
    }

    @Override
    public int getItemCount() {
        return slots != null ? slots.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final TextView dateTime, sub;
        final MaterialButton btn;

        VH(@NonNull View itemView) {
            super(itemView);
            dateTime = itemView.findViewById(R.id.tvSlotDateTime);
            sub = itemView.findViewById(R.id.tvSlotSub);
            btn = itemView.findViewById(R.id.btnSlotAction);
        }
    }
}
