package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.core.content.ContextCompat;
import androidx.recyclerview.widget.RecyclerView;

import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.CalendarDayDto;

import java.util.List;

public class CalendarDayAdapter extends RecyclerView.Adapter<CalendarDayAdapter.VH> {
    private final List<CalendarDayDto> days;

    public CalendarDayAdapter(List<CalendarDayDto> days) {
        this.days = days;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_calendar_day, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        CalendarDayDto d = days.get(position);
        holder.num.setText(String.valueOf(d.day));
        if ("completed".equalsIgnoreCase(d.status)) {
            holder.cell.setBackgroundResource(R.drawable.bg_card_soft_green);
            holder.dot.setText("✓");
            holder.dot.setTextColor(ContextCompat.getColor(holder.itemView.getContext(), R.color.rf_low));
        } else if ("missed".equalsIgnoreCase(d.status)) {
            holder.cell.setBackgroundResource(R.drawable.bg_card_beige);
            holder.dot.setText("✕");
            holder.dot.setTextColor(ContextCompat.getColor(holder.itemView.getContext(), R.color.rf_high));
        } else if ("scheduled".equalsIgnoreCase(d.status)) {
            holder.cell.setBackgroundResource(R.drawable.bg_card_beige);
            holder.dot.setText("•");
            holder.dot.setTextColor(ContextCompat.getColor(holder.itemView.getContext(), R.color.rf_muted));
        } else {
            holder.cell.setBackgroundResource(R.drawable.bg_card_white);
            holder.dot.setText("");
        }
    }

    @Override
    public int getItemCount() {
        return days != null ? days.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final LinearLayout cell;
        final TextView num, dot;

        VH(@NonNull View itemView) {
            super(itemView);
            cell = itemView.findViewById(R.id.llCalDayCell);
            num = itemView.findViewById(R.id.tvCalDayNum);
            dot = itemView.findViewById(R.id.tvCalDayDot);
        }
    }
}
