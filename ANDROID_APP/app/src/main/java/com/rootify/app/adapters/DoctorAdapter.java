package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.button.MaterialButton;
import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.DoctorDto;

import java.util.List;

public class DoctorAdapter extends RecyclerView.Adapter<DoctorAdapter.VH> {
    public interface OnDoctorSelect {
        void onSelect(DoctorDto doctor);
    }

    private final List<DoctorDto> doctors;
    private final OnDoctorSelect listener;

    public DoctorAdapter(List<DoctorDto> doctors, OnDoctorSelect listener) {
        this.doctors = doctors;
        this.listener = listener;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_doctor, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        DoctorDto d = doctors.get(position);
        holder.name.setText(d.fullName);
        holder.spec.setText(d.specialization);
        holder.meta.setText(d.qualification + " • " + d.yearsOfExperience + " yrs • " + d.clinicName
                + " • " + d.availableSlotsCount + " open slots");
        holder.btn.setOnClickListener(v -> listener.onSelect(d));
    }

    @Override
    public int getItemCount() {
        return doctors != null ? doctors.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final TextView name, spec, meta;
        final MaterialButton btn;

        VH(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.tvDocItemName);
            spec = itemView.findViewById(R.id.tvDocItemSpec);
            meta = itemView.findViewById(R.id.tvDocItemMeta);
            btn = itemView.findViewById(R.id.btnViewDocSlots);
        }
    }
}
