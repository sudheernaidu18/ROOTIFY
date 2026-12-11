package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.button.MaterialButton;
import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.TreatmentDto;

import java.util.List;

public class TreatmentAdapter extends RecyclerView.Adapter<TreatmentAdapter.VH> {
    public interface OnMarkDone {
        void onMark(TreatmentDto treatment);
    }

    private final List<TreatmentDto> items;
    private final OnMarkDone listener;

    public TreatmentAdapter(List<TreatmentDto> items, OnMarkDone listener) {
        this.items = items;
        this.listener = listener;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_treatment, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        TreatmentDto t = items.get(position);
        holder.name.setText(t.treatmentName);
        String time = t.scheduleTime != null && t.scheduleTime.length() >= 5 ? t.scheduleTime.substring(0, 5) : "";
        holder.sub.setText("Schedule: " + time + " • Compliance: " + t.compliancePct + "%");

        if ("completed".equalsIgnoreCase(t.todayStatus)) {
            holder.btn.setText("Done Today");
            holder.btn.setEnabled(false);
        } else {
            holder.btn.setText("Mark Done");
            holder.btn.setEnabled(true);
            holder.btn.setOnClickListener(v -> listener.onMark(t));
        }
    }

    @Override
    public int getItemCount() {
        return items != null ? items.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final TextView name, sub;
        final MaterialButton btn;

        VH(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.tvTreatName);
            sub = itemView.findViewById(R.id.tvTreatSub);
            btn = itemView.findViewById(R.id.btnMarkDone);
        }
    }
}
