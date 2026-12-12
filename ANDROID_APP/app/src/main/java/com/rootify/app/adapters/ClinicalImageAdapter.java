package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.bumptech.glide.Glide;
import com.google.android.material.button.MaterialButton;
import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.ClinicalImageDto;
import com.rootify.app.utils.BackendResolver;

import java.util.List;

public class ClinicalImageAdapter extends RecyclerView.Adapter<ClinicalImageAdapter.VH> {
    public interface OnDeleteClick {
        void onDelete(ClinicalImageDto image);
    }

    private final List<ClinicalImageDto> images;
    private final OnDeleteClick onDeleteClick;

    public ClinicalImageAdapter(List<ClinicalImageDto> images, OnDeleteClick onDeleteClick) {
        this.images = images;
        this.onDeleteClick = onDeleteClick;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_clinical_image, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        ClinicalImageDto img = images.get(position);
        holder.angle.setText(img.angle + " View");
        holder.date.setText(img.captureDate != null ? img.captureDate : "");

        String resolvedUrl = BackendResolver.resolveMediaUrl(holder.itemView.getContext(), img.imageUrl);
        Glide.with(holder.itemView.getContext())
                .load(resolvedUrl)
                .centerCrop()
                .into(holder.photo);

        if (onDeleteClick == null) {
            holder.btnDelete.setVisibility(View.GONE);
        } else {
            holder.btnDelete.setVisibility(View.VISIBLE);
            holder.btnDelete.setOnClickListener(v -> onDeleteClick.onDelete(img));
        }
    }

    @Override
    public int getItemCount() {
        return images != null ? images.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final ImageView photo;
        final TextView angle, date;
        final MaterialButton btnDelete;

        VH(@NonNull View itemView) {
            super(itemView);
            photo = itemView.findViewById(R.id.ivItemClinical);
            angle = itemView.findViewById(R.id.tvItemAngle);
            date = itemView.findViewById(R.id.tvItemDate);
            btnDelete = itemView.findViewById(R.id.btnDeleteClinicalImage);
        }
    }
}
