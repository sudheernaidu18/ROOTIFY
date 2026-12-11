package com.rootify.app.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.RadioButton;
import android.widget.RadioGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.rootify.app.R;
import com.rootify.app.models.RootifyModels.OptionDto;
import com.rootify.app.models.RootifyModels.QuestionDto;

import java.util.List;

public class QuestionAdapter extends RecyclerView.Adapter<QuestionAdapter.VH> {
    private final List<QuestionDto> questions;

    public QuestionAdapter(List<QuestionDto> questions) {
        this.questions = questions;
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_question, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        QuestionDto q = questions.get(position);
        holder.title.setText(q.number + ". " + q.question);
        holder.rg.setOnCheckedChangeListener(null);
        holder.rg.removeAllViews();

        if (q.options != null) {
            for (OptionDto opt : q.options) {
                RadioButton rb = new RadioButton(holder.itemView.getContext());
                rb.setText(opt.label);
                rb.setTextSize(13f);
                rb.setId(View.generateViewId());
                rb.setChecked(opt.key.equals(q.selectedOptionKey));
                rb.setOnClickListener(v -> q.selectedOptionKey = opt.key);
                holder.rg.addView(rb);
            }
        }
    }

    @Override
    public int getItemCount() {
        return questions != null ? questions.size() : 0;
    }

    static class VH extends RecyclerView.ViewHolder {
        final TextView title;
        final RadioGroup rg;

        VH(@NonNull View itemView) {
            super(itemView);
            title = itemView.findViewById(R.id.tvQuestionTitle);
            rg = itemView.findViewById(R.id.rgQuestionOptions);
        }
    }
}
