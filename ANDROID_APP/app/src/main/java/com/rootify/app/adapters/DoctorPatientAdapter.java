package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.button.MaterialButton;
import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.PatientSummaryDto;

import java.util.List;

public class DoctorPatientAdapter extends RecyclerView.Adapter<DoctorPatientAdapter.VH> {
    public interface OnPatientClick {
        void onSelect(PatientSummaryDto patient);
    }

    private final List<PatientSummaryDto> patients;
    private final OnPatientClick listener;

    public DoctorPatientAdapter(List<PatientSummaryDto> patients, OnPatientClick listener) {
        this.patients = patients;
        this.listener = listener;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_doctor_patient, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        PatientSummaryDto p = patients.get(position);
        holder.name.setText("#" + p.id + " • " + p.fullName);
        String risk = p.latestRiskTier != null ? p.latestRiskTier + " Risk" : "Unassessed";
        holder.meta.setText(risk + " • Compliance: " + p.compliancePercentage + "% • Photos: " + p.totalImages);
        holder.btn.setOnClickListener(v -> listener.onSelect(p));
    }

    @Override
    public int getItemCount() {
        return patients != null ? patients.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final TextView name, meta;
        final MaterialButton btn;

        VH(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.tvPatListName);
            meta = itemView.findViewById(R.id.tvPatListMeta);
            btn = itemView.findViewById(R.id.btnOpenPatDetail);
        }
    }
}
