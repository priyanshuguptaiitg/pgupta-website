package com.example.BugTrackingSystem.model;

import lombok.Data;
import lombok.NoArgsConstructor;

import javax.persistence.*;
import javax.validation.constraints.NotBlank;
import javax.validation.constraints.NotNull;
import java.util.Date;

import static javax.persistence.FetchType.LAZY;
import static javax.persistence.GenerationType.IDENTITY;

@Data
@NoArgsConstructor
@Entity
@Table(name = "bug")
public class Bug {
    @Id
    @GeneratedValue(strategy = IDENTITY)
    private Long bugId;

    @NotBlank(message = "Bug title is required")
    private String title;

    @ManyToOne(fetch = LAZY)
    @JoinColumn(name ="projectId", referencedColumnName = "projectId")
    private Project project;

    @ManyToOne(fetch = LAZY)
    @JoinColumn(name ="userId", referencedColumnName = "userId")
    private User user;

    @NotNull
    private Integer priority;
    @NotNull
    private Date deadline;
    @NotNull
    private State state;

    public Bug(String title, Project project, User user, Integer priority, Date deadline, State state) {
        this.title=title;
        this.project=project;
        this.user=user;
        this.priority=priority;
        this.deadline=deadline;
        this.state=state;
    }
}
