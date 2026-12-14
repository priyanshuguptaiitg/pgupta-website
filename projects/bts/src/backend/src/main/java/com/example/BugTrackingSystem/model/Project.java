package com.example.BugTrackingSystem.model;

import lombok.AllArgsConstructor;
import lombok.Data;
import lombok.NoArgsConstructor;

import javax.persistence.*;
import javax.validation.constraints.NotBlank;
import java.util.Date;

import static javax.persistence.FetchType.LAZY;
import static javax.persistence.GenerationType.IDENTITY;

@Data
@AllArgsConstructor
@NoArgsConstructor
@Entity
@Table(name = "project")
public class Project {
    @Id
    @GeneratedValue(strategy = IDENTITY)
    private Long projectId;

    @NotBlank(message = "Project Name is required")
    private String projectName;

    @NotBlank(message = "Project Description is required")
    private String description;

    @OneToOne(fetch = LAZY)
    private User manager;
    private Date startDate;

    public Project(Long projectId,String projectName, String description, Date startDate, User manager) {
        this.projectId=projectId;
        this.projectName=projectName;
        this.description=description;
        this.startDate=startDate;
        this.manager=manager;
    }
}
